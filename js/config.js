// =============================================
// CONFIGURAÇÕES
// Para trocar a API, edite somente este arquivo.
// =============================================

// URL do App da Web do Apps Script (termina em /exec)
const API_URL = "https://script.google.com/macros/s/AKfycbxBBwzJ3ZTVqvTKSNAgHo39nmmug-Z-Brfqf0mwI06LWd689-pR7NiGXhm_7ffIcEbRcw/exec";

// Nomes exibidos para cada aba da planilha (a ordem vira a ordem do menu)
const NOMES_TELAS = {
    Colaboradores: "Colaboradores",
    Desligamentos: "Desligamentos",
    Experiencias: "Experiências",
    Provas: "Provas",
    Resultados: "Resultados"
};

// Colunas que viram caixa de texto grande no formulário
const CAMPOS_LONGOS = /observa|descri|motivo|parecer/i;
