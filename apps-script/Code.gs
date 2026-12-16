/**
 * API do Painel de RH (Apps Script) para a página no GitHub Pages.
 * Todas as chamadas são POST com corpo JSON (Content-Type text/plain).
 *   { acao: "menu" }                         -> cartões da aba Painel
 *   { acao: "listar", tela: "Colaboradores" } -> cabeçalhos e linhas
 *   { acao: "salvar", tela, id, registro }    -> atualiza (com id) ou cria (sem id)
 * Proteção: defina a chave em Configurações do projeto > Propriedades do script
 * com o nome CHAVE_ACESSO. Toda chamada precisa enviar { chave: "..." }.
 */

const SPREADSHEET_ID = '';   // vazio = planilha onde o script foi criado
const PANEL_SHEET = 'Painel';
const TABLES = {
  Colaboradores: 'COL',
  Desligamentos: 'DES',
  Experiencias: 'EXP',
  Provas: 'PRV',
  Resultados: 'RES'
};

function doPost(e) {
  let resposta;
  try {
    const req = JSON.parse(e.postData.contents || '{}');
    const chave = PropertiesService.getScriptProperties().getProperty('CHAVE_ACESSO');
    if (!chave) throw new Error('CHAVE_ACESSO não configurada no Apps Script.');
    if (req.chave !== chave) {
      Utilities.sleep(800); // atrasa tentativas de adivinhar
      return json_({ sucesso: false, mensagem: 'Chave de acesso inválida.', chaveInvalida: true });
    }
    if (req.acao === 'menu') resposta = getMenu();
    else if (req.acao === 'listar') resposta = getTable(req.tela);
    else if (req.acao === 'salvar') resposta = { id: saveRecord(req.tela, req.id || '', req.registro || {}) };
    else throw new Error('Ação desconhecida: ' + req.acao);
    resposta.sucesso = true;
  } catch (err) {
    resposta = { sucesso: false, mensagem: err.message };
  }
  return json_(resposta);
}

function doGet() {
  return json_({ sucesso: true, mensagem: 'API do Painel de RH no ar. Use POST.' });
}

function json_(obj) {
  return ContentService.createTextOutput(JSON.stringify(obj)).setMimeType(ContentService.MimeType.JSON);
}

function ss_() {
  return SPREADSHEET_ID ? SpreadsheetApp.openById(SPREADSHEET_ID) : SpreadsheetApp.getActiveSpreadsheet();
}

function sheet_(name) {
  if (!Object.prototype.hasOwnProperty.call(TABLES, name)) throw new Error('Tela desconhecida: ' + name);
  const sh = ss_().getSheetByName(name);
  if (!sh) throw new Error('Aba não encontrada: ' + name);
  return sh;
}

/** Menu montado a partir da aba Painel (só linhas com Ativo = Sim). */
function getMenu() {
  const sh = ss_().getSheetByName(PANEL_SHEET);
  const items = [];
  if (sh) {
    const v = sh.getDataRange().getDisplayValues();
    const h = v.shift() || [];
    const c = name => h.indexOf(name);
    v.forEach(r => {
      const tela = r[c('Tela')];
      if (String(r[c('Ativo')]).trim().toLowerCase() === 'sim' && TABLES[tela] !== undefined) {
        items.push({
          ordem: Number(r[c('Ordem')]) || 999,
          titulo: r[c('Titulo')],
          descricao: r[c('Descricao')],
          tela: tela
        });
      }
    });
    items.sort((a, b) => a.ordem - b.ordem);
  }
  return { items: items, tabelas: Object.keys(TABLES) };
}

/** Devolve cabeçalhos, linhas e colunas calculadas por fórmula (somente leitura). */
function getTable(name) {
  const sh = sheet_(name);
  const lastRow = sh.getLastRow();
  const lastCol = sh.getLastColumn();
  if (lastCol === 0) return { headers: [], rows: [], formulaCols: [] };
  const headers = sh.getRange(1, 1, 1, lastCol).getDisplayValues()[0];
  let rows = [];
  const formulaCols = {};
  if (lastRow >= 2) {
    const range = sh.getRange(2, 1, lastRow - 1, lastCol);
    const values = range.getDisplayValues();
    const formulas = range.getFormulas();
    formulas.forEach(r => r.forEach((f, j) => { if (f) formulaCols[j] = true; }));
    rows = values
      .map((r, i) => ({ row: i + 2, values: r }))
      .filter(o => o.values.some(x => x !== ''));
  }
  return { headers: headers, rows: rows, formulaCols: Object.keys(formulaCols).map(Number) };
}

/**
 * Salva um registro. record = { cabeçalho: valor }.
 * Se id vier preenchido, atualiza a linha desse ID; senão cria uma nova linha com ID automático.
 * Células com fórmula nunca são sobrescritas.
 */
function saveRecord(name, id, record) {
  const lock = LockService.getDocumentLock();
  lock.waitLock(20000);
  try {
    const sh = sheet_(name);
    const lastCol = sh.getLastColumn();
    const lastRow = sh.getLastRow();
    const headers = sh.getRange(1, 1, 1, lastCol).getDisplayValues()[0];
    const ids = lastRow >= 2 ? sh.getRange(2, 1, lastRow - 1, 1).getDisplayValues().map(r => r[0]) : [];

    if (id) {
      const idx = ids.indexOf(id);
      if (idx < 0) throw new Error('Registro ' + id + ' não encontrado. Recarregue a tela.');
      const rowNum = idx + 2;
      const range = sh.getRange(rowNum, 1, 1, lastCol);
      const current = range.getValues()[0];
      const formulas = range.getFormulas()[0];
      const out = headers.map((h, j) => {
        if (formulas[j]) return formulas[j];
        if (j === 0) return current[0]; // ID não muda
        return Object.prototype.hasOwnProperty.call(record, h) ? clean_(record[h]) : current[j];
      });
      range.setValues([out]);
      return id;
    }

    // Novo registro
    const prefix = TABLES[name];
    let max = 0;
    ids.forEach(v => {
      const m = String(v).match(new RegExp('^' + prefix + '-(\\d+)$'));
      if (m) max = Math.max(max, Number(m[1]));
    });
    const newId = prefix + '-' + String(max + 1).padStart(3, '0');
    const rowNum = lastRow + 1;
    const prevFormulas = lastRow >= 2 ? sh.getRange(lastRow, 1, 1, lastCol).getFormulas()[0] : [];
    const out = headers.map((h, j) => {
      if (j === 0) return newId;
      if (prevFormulas[j]) return '';
      return clean_(record[h]);
    });
    sh.getRange(rowNum, 1, 1, lastCol).setValues([out]);
    // Copia fórmulas da linha anterior (ex.: Dias Restantes), ajustando as referências.
    prevFormulas.forEach((f, j) => {
      if (f && j > 0) sh.getRange(lastRow, j + 1).copyTo(sh.getRange(rowNum, j + 1));
    });
    return newId;
  } finally {
    lock.releaseLock();
  }
}

function clean_(v) {
  if (v === undefined || v === null) return '';
  const s = String(v).trim();
  // Impede que um texto digitado vire fórmula na planilha.
  return /^[=+\-@]/.test(s) && !/^-?\d/.test(s) ? "'" + s : s;
}
