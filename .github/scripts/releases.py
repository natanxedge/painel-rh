"""Cria as tags e releases que faltam a partir do CHANGELOG.md.

Para cada seção "## [X.Y.Z] - data" do CHANGELOG:
- se a tag vX.Y.Z já existe, pula;
- se a seção cita um PR "(#N)", usa o commit de merge desse PR;
- senão, se X.Y.Z é a versão atual de js/config.json, usa o commit atual;
- cria a release com o texto da seção. A versão de config.json fica marcada como a mais recente.
"""
import json, os, re, subprocess, time

def sh(*args, tentativas=3):
    for i in range(tentativas):
        r = subprocess.run(args, capture_output=True, text=True)
        if r.returncode == 0:
            return r.stdout.strip()
        if i == tentativas - 1:
            raise SystemExit(f"Falhou: {' '.join(args[:3])}…\n{r.stderr}")
        time.sleep(3)

changelog = open("CHANGELOG.md", encoding="utf-8").read()
atual = json.load(open("js/config.json", encoding="utf-8")).get("versao")
tags = set(sh("git", "tag", "-l").split())
repo = os.environ["GITHUB_REPOSITORY"]

secoes = re.finditer(r"^## \[(\d+\.\d+\.\d+)\][^\n]*\n(.*?)(?=^## |\Z)", changelog, re.S | re.M)
for m in reversed(list(secoes)):  # da mais antiga para a mais nova
    versao, texto = m.group(1), m.group(2).strip()
    tag = "v" + versao
    if tag in tags:
        continue
    prs = re.findall(r"\(#(\d+)\)", texto)
    if prs:
        commit = sh("gh", "api", f"repos/{repo}/pulls/{prs[-1]}", "--jq", ".merge_commit_sha")
    elif versao == atual:
        commit = os.environ["GITHUB_SHA"]
    else:
        print(f"{tag}: sem PR citado e não é a versão atual, pulando")
        continue
    if not commit or commit == "null":
        print(f"{tag}: PR ainda não mergeado, pulando")
        continue
    sh("gh", "release", "create", tag, "--target", commit, "--title", tag, "--notes", texto,
       "--latest=" + ("true" if versao == atual else "false"))
    print(f"{tag}: criada em {commit[:7]}")
