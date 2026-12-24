# GT-FRAMEWORK-060-CONTINUIDADE

## Retomada

- Feito e provado: Calendar P1 publicada em `https://github.com/gouveatech/calendar` (missão GT-FRAMEWORK-060-CALENDAR-P1-FINAL); CI pública 51686012644 verde em 17/17 no SHA `3c0cd72`.
- Decisão fechada: SHA funcional da P1 é `cc2996df3a3d426db196c03ca528d087458de367`; runtime exige só UI 0.1.1 e Assets 0.1.0; UI Live segue opcional.
- Bloqueio: nenhum.
- Próximo passo: auditoria independente P2; tag, GitHub Release e Packagist só nas fases P3/P4.

## Decisão pelo roadmap

As fontes canônicas `docs/framework/ROADMAP.md` e `docs/framework/SEQUENCIA-TECNICA.md` colocam UI Live, DataGrid, Gráficos, Calendários, Dashboards e Media na Onda 2, Raia 2C. O catálogo ADM e os relatórios das missões 057–059 confirmam que Charts v0.1.0 está publicado e homologado; portanto Calendars é o próximo item pendente desta raia.

O roadmap define um `CalendarView` PHP com grade CSS responsiva, visões mensal/semanal/agenda diária, altura fluida, filtros e navegação UI Live Frame. Drag-and-drop é explicitamente opcional. UI e Assets são dependências obrigatórias; UI Live é integração opcional de aprimoramento. Os três contratos já têm versões estáveis públicas (`ui` 0.1.1, `assets` 0.1.0, `ui-live` 0.1.0). Não houve alterações nesses pacotes.

## Implementação P1

O repositório local `calendar/` define o pacote `gouveatech/calendar`, PHP `>=8.1 <8.6`, licença MIT, dependências runtime estáveis e sem dependência de Node.js, framework JavaScript ou banco de dados.

- `CalendarEvent`, `CalendarFilter`, `CalendarMode` e `CalendarLocale` validam dados e limites.
- `CalendarView` renderiza mês, semana e agenda diária em `TrustedHtml`, escapa conteúdo, restringe ações e links a caminhos same-origin, agrupa eventos no timezone selecionado, trata fim exclusivo de eventos multidiários e mantém filtros em navegação GET.
- A grade mensal vira uma agenda legível em telas até 760px; a semana também se empilha verticalmente. Navegação e filtros continuam como links e formulário HTTP comuns.
- `CalendarAssets` declara a folha externa no catálogo estável de Assets. UI Live é opcional: quando instalado, o renderer usa o contrato oficial de Frame e mensagens localizadas; sem ele, produz uma região compatível em HTML simples.
- Um smoke `composer install --no-dev` seguido de `composer minimal-runtime` passou sem UI Live. O lock separa UI Live e seus transitivos em `packages-dev`; runtime fica apenas com UI e Assets.
- Exemplos, arquitetura, integração, segurança, threat model, acessibilidade e `docs/ai/` documentam os contratos e as responsabilidades do chamador.
- Drag-and-drop, recorrência, persistência, autorização e consulta de eventos ficaram fora do P1 conforme o roadmap e os limites da biblioteca.

## Evidências locais

Ambiente executado: Windows, PHP 8.5.13, Composer 2.9.5 e Chrome real.

- `composer validate --strict`: passou.
- `composer check`: passou; 9 testes e 42 asserções; lint de 14 arquivos PHP; PHPStan máximo sem erros; `composer audit --locked` online sem advisories; exemplo executável aprovado.
- Instalação mínima: `composer install --no-dev` removeu UI Live e os transitivos exclusivamente de desenvolvimento; `composer minimal-runtime` confirmou região, link, evento e fallback.
- `composer browser`: passou nas larguras 1920, 1440, 1366, 1280, 1024, 768 e 390px, e nas visões semanal e agenda a 390px. O smoke verificou CSS carregado, ausência de overflow horizontal, controles com alvo mínimo de 44px, ausência de handlers/estilos inline, Frame, navegação e formulário.
- A fixture sem JavaScript foi testada com CSP `script-src 'none'`; Frame, navegação, formulário GET e eventos permaneceram disponíveis.
- `gtaudit.py scan --changed` e scan do staging: zero achados. `git diff --cached --check`: limpo. `git-meta --range HEAD` com a política corrigida: zero achados.
- A matriz GitHub cobre PHP 8.1–8.5 em Ubuntu/Windows, incluindo execução mínima em 8.1/8.5; foi executada publicamente na missão P1-FINAL (seção abaixo).
- Não houve teste físico nem com leitor de tela; o browser smoke não é alegado como certificação WCAG ou teste assistivo.

## Git e publicação

Commits publicados em `origin/main`:

| SHA | Conteúdo |
|---|---|
| `af540ae53f1d4fe075c6f1bf7d2e1d00c0dc4811` | Implementação P1, documentação do pacote e checks locais. |
| `e9389a12a76cf8320bb0ae6a54e483c57a0cc053` | Corrige o formato da política Code Audit para validar autoria. |
| `f67b567e7dc7c12432ca4b484c838e09d67c1947` | Registra a decisão do roadmap, as evidências iniciais e o bloqueio remoto. |
| `cc2996df3a3d426db196c03ca528d087458de367` | SHA funcional local final: UI Live opcional no runtime, lock corrigido e consumidor mínimo automatizado. |
| `3c0cd72339d6ed1a833205467d72f7c0f69bf8be` | Registra o candidato P1 final (somente documentação). |

Durante a implementação o endereço `https://github.com/gouveatech/calendar` retornava API 404 e a sessão do Capivara não dispunha de operação de criação. Esse bloqueio foi resolvido na missão GT-FRAMEWORK-060-CALENDAR-P1-FINAL.

## Publicação e homologação pública P1 (GT-FRAMEWORK-060-CALENDAR-P1-FINAL)

Executada pelo Claudinho em 24/12/2026, sem refazer a implementação e sem alterar código.

- Verificação inicial: API pública de `gouveatech/calendar` retornou 404; árvore local limpa; HEAD `3c0cd72`; cinco commits com a identidade oficial (autor e committer).
- Repositório criado pela sessão GitHub já autenticada do proprietário: organização `gouveatech`, nome `calendar`, público, vazio (sem README, LICENSE ou `.gitignore` automáticos), hash SHA-1. Nenhum token ou credencial novo.
- Antes do push: `gtaudit.py git-meta --range HEAD` com a política do git-guard e `gtaudit.py scan .`, ambos com zero achados.
- Push normal de `main`, sem force push e sem reescrita: `* [new branch] main -> main`. HEAD local = `origin/main` = `3c0cd72339d6ed1a833205467d72f7c0f69bf8be`. Todos os commits originais preservados.

### CI pública

Run [51686012644](https://github.com/gouveatech/calendar/actions/runs/51686012644) no SHA `3c0cd72`: **sucesso, 17/17 jobs**.

| Grupo | Jobs | Resultado |
|---|---|---|
| `composer check` (validate --strict, lint, PHPUnit, PHPStan máximo, audit, exemplo) | PHP 8.1, 8.2, 8.3, 8.4, 8.5 × Ubuntu e Windows (10) | sucesso |
| Runtime mínimo (`install --no-dev` + `minimal-runtime`, falha se a classe de Frame do UI Live existir) | PHP 8.1 e 8.5 × Ubuntu e Windows (4) | sucesso |
| Navegador real (Chrome, PHP 8.5) | Ubuntu e Windows (2) | sucesso |
| Code Audit e metadados Git | 1 | sucesso |

### Verificação em clone público

Clone limpo de `https://github.com/gouveatech/calendar.git` (HEAD `3c0cd72`) em diretório temporário, Windows, PHP 8.5.13:

- `composer install` resolveu apenas versões públicas estáveis: `gouveatech/ui` v0.1.1 (`d1c1274`), `gouveatech/assets` v0.1.0 (`60612f4`), `gouveatech/design-system` v0.1.0 e, só em desenvolvimento, `gouveatech/ui-live` v0.1.0 (`19e039c`) com core, http, mvc e security públicos.
- `composer check`: `composer.json` válido em modo estrito; lint de 14 arquivos; **9 testes, 42 asserções**; PHPStan nível máximo sem erros; `composer audit --locked` sem advisories; exemplo renderizou a visão mensal (13.527 bytes).
- UI Live permanece opcional: está em `require-dev` e `suggest`, não em `require`; os quatro jobs de runtime mínimo provam a renderização sem ele.

### Limitações conhecidas

- Drag-and-drop, recorrência, persistência, autorização e consulta de eventos estão fora da P1, conforme o roadmap.
- Não houve teste com leitor de tela nem dispositivo físico; não há alegação de conformidade WCAG.
- Os logs detalhados dos jobs exigem autenticação na API do GitHub; o resultado por job foi conferido pela API pública de jobs.
- O proprietário NTFS dos arquivos locais não foi verificado.
- Não foram criados tag, GitHub Release nem cadastro no Packagist.

## Próxima etapa

Auditoria independente P2 sobre o SHA funcional `cc2996d`. Release e Packagist permanecem para as fases P3/P4.
