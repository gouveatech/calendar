# GT-FRAMEWORK-061-CALENDAR-AUDIT

Auditoria independente P2 de `gouveatech/calendar` (Onda 2, Raia 2C). Auditor: Claudinho (Claude Code). Implementação P1: Capivara (Codex). Data: 24/12/2026.

## Retomada

- Feito e provado: oito defeitos reproduzidos e corrigidos (D1–D8), cada um com regressão que falha no código P1 `cc2996d`; CI funcional 51689056448 verde em 17/17 no SHA `c74af10`.
- Decisão fechada: SHA funcional aprovado para release é `c74af10f20f1afa0063bbfd3e2bcb5de9366f146`; runtime continua só com UI 0.1.1 e Assets 0.1.0; UI Live segue opcional.
- Bloqueio: nenhum.
- Próximo passo: P3/P4 (tag anotada v0.1.0, GitHub Release, Packagist e webhook) sobre `c74af10` ou commit posterior só documental.

## Escopo auditado

Código-fonte em `src/`, folha `resources/calendar.css`, testes, scripts de CI e de navegador, documentação de contratos e as fontes `docs/framework/ROADMAP.md` e `docs/framework/SEQUENCIA-TECNICA.md` do ADM. Base: SHA funcional P1 `cc2996df3a3d426db196c03ca528d087458de367` (HEAD publicado `318aacd`).

- **Arquitetura:** `CalendarView` sem estado, sem banco, sem estado global. Dados (`CalendarEvent`, `CalendarFilter`) separados da apresentação. Dependências de runtime `gouveatech/ui ^0.1.1` e `gouveatech/assets ^0.1.0`; `gouveatech/ui-live` em `require-dev` e `suggest`. Escopo conforme o roadmap: sem persistência, recorrência ou drag-and-drop. Nenhuma dependência nova foi introduzida.
- **Funcional:** visões mensal, semanal e agenda; navegação; filtros GET; eventos consecutivos, multidiários, simultâneos e sobrepostos; fim exclusivo; meses de 28 a 31 dias; anos bissextos (2024, 2032) e não bissextos seculares (2100); virada de ano; fusos e horário de verão; localização pt-BR e en-US; listas vazias; limites; datas e intervalos inválidos.
- **Segurança:** XSS em títulos, HTML e atributos maliciosos, URLs externas e variações (`/\`, tab, quebra de linha, U+2028), parâmetros e filtros manipulados, UTF-8 inválido, caracteres de controle, valores fora de limite e consumo de recursos.
- **Acessibilidade e responsividade:** semântica, ordem de foco, teclado, rótulos, contraste, alvos e overflow no Chrome real.
- **UI Live e fallback:** os dois modos, no navegador e em consumidor Composer descartável.

Já estavam corretos e não foram alterados: escape contextual (`Escaper::text`/`attribute`), recusa de URLs não locais e de `//`, `/\`, controles e tamanho acima de 2048 bytes (pela `UrlPolicy` da UI), fim exclusivo, rejeição de fim ≤ início, títulos sem caractere visível, frame id inválido e filtros com valor fora das opções.

## Defeitos encontrados e corrigidos

| ID | Severidade | Defeito e reprodução | Causa | Correção | Regressão |
|---|---|---|---|---|---|
| D7 | Alta | Amplificação de marcação sem teto. Cada evento se repete em até 73 lugares (42 células e 31 dias da agenda móvel). Com 100 eventos de um mês (10% do limite), títulos de 500 aspas e `href` de 2048 `&`, a renderização estoura `memory_limit=128M`; com 1000 eventos estoura até 1 GB; 20 eventos já geram 15,9 MB | Nenhum limite por dia; o limite de 1000 eventos não limitava a saída | `MONTH_EVENTS_PER_DAY = 3` (grade e agenda móvel) e `WEEK_EVENTS_PER_DAY = 10`; o restante vira link "+N mais" para a agenda do dia, preservando filtros. Pior caso com 1000 eventos: mês 2,4 MB/16 MB de pico, semana 0,9 MB/10 MB, agenda 12,8 MB/34 MB (linear) | `testBusyDaysAreCappedWithAnAccessibleLinkToTheDayAgenda`, `testAdversarialMaximumInputStaysBoundedInMonthAndWeek` |
| D1 | Média | Em fuso cujo horário de verão começa à meia-noite, o dia da virada terminava às 01:00 do dia seguinte. Evento das 00:10–00:50 de 07/09/2026 (America/Santiago) e de 05/11/2018 (America/Sao_Paulo) aparecia também no dia anterior, inclusive na agenda | `endOfDay = startOfDay + 1 day`, com `startOfDay` às 01:00 | Fim do dia = próxima data à meia-noite | `testDstStartingAtMidnightDoesNotLeakEventsIntoThePreviousDay` |
| D2 | Média | Evento de dia inteiro era tratado como instante. Feriado 25/12 00:00 UTC aparecia em 24 e 25/12 em São Paulo, com "Dia inteiro" no dia 24 e `datetime` de instante | Conversão do instante para o fuso da visão | Eventos `allDay` são datas de calendário no próprio fuso; fim à meia-noite é exclusivo; `datetime` usa `Y-m-d` | `testAllDayEventsKeepTheirCalendarDatesAcrossTimezones` |
| D3 | Média | Dois calendários com filtros na mesma página geravam o id `gt-calendar-filter-team` duplicado; o `<label for>` do segundo apontava para o select do primeiro | Id fixo sem o `frameId` | Id `<frameId>-filter-<nome>` | `testFilterControlIdsAreScopedToTheFrame` |
| D4 | Baixa | Em en-US o horário saía no formato 24 h (`15:05`) | `format('H:i')` para todas as localidades | `g:i A` em en-US (`3:05 PM`); pt-BR mantém `H:i` | `testEventTimesFollowTheLocaleClockConvention` |
| D5 | Baixa | Controles C1 (U+0080–U+009F) eram aceitos em títulos, rótulos e facetas, embora a validação declare recusar controles | Classe `[\x00-\x1f\x7f]` cobria só C0 e DEL | `\p{Cc}` | `testC1ControlCharactersAreRejected` |
| D6 | Baixa | A navegação gerava datas que um parser `Y-m-d` não aceita: `10000-01-01` a partir de 12/9999 e `0000-12-01` a partir de 01/0001 | Links sem faixa | Links só para anos 0001–9999; controle de período fora da faixa sai desativado (`aria-disabled`) | `testNavigationStaysWithinTheFourDigitYearRange` |
| D8 | Baixa | Título de evento sem link era sublinhado como link, induzindo cliques sem efeito (visto no Chrome) | Sublinhado aplicado à classe, não ao `<a>` | Sublinhado só em `a.gt-calendar__event-title`; confirmado no Chrome (`span`: none; `a`: underline) | `testOnlyLinkedEventTitlesAreUnderlined` |

Contratos públicos preservados: a assinatura de `render()` e os construtores não mudaram. Foram adicionadas as constantes públicas `MONTH_EVENTS_PER_DAY` e `WEEK_EVENTS_PER_DAY`. A mudança de comportamento dos ids de filtro e dos eventos `allDay` está documentada em `CHANGELOG.md`, `ARCHITECTURE.md`, `docs/INTEGRATION.md`, `docs/ACCESSIBILITY.md` e `docs/ai/current.md`.

### Prova de que as regressões detectam os defeitos

`src/` de `cc2996d` foi exportado com `git archive` e carregado antes do código atual por um bootstrap descartável. Resultado com o código P1: 9 testes, 6 falhas e 1 erro (D1–D7). O teste adversarial estourou `memory_limit=1G`, e a regra de CSS do D8 falhou contra o CSS original. Os dois testes de comportamento que já estava correto (meses e bissextos; sobreposição e ordem) passam nos dois códigos.

## Testes e qualidade

| Verificação | Resultado |
|---|---|
| `composer validate --strict` | válido |
| Lint | 15 arquivos sem erro |
| PHPUnit | **20 testes, 88 asserções** (P1: 9/42) |
| PHPStan nível máximo | sem erros, sem baseline nem supressões |
| `composer audit --locked` | sem advisories |
| Exemplo | visão mensal renderizada |
| `composer browser` (Chrome real) | 1920, 1440, 1366, 1280, 1024, 768 e 390 px; semana e agenda a 390 px; sem JavaScript: aprovado |
| Runtime mínimo | clone público de `c74af10`, `install --no-dev`: só `assets`, `design-system` e `ui`; `composer minimal-runtime` aprovado |
| Code Audit e git-meta | zero achados |

## Navegador real (Chrome) e acessibilidade

Fixture de auditoria descartável com dados sintéticos, CSP estrita (`script-src 'self'` ou `'none'`, `style-src 'self'`, sem inline), Design System, CSS do UI Live e runtime oficial `ui-live.mjs` 0.1.0.

- **XSS:** título `<img src=x onerror=alert(1)>"'&` exibido como texto; nenhum `img`, `script` ou `onerror` no DOM.
- **UI Live instalado:**
  - Clique em "Próximo período": mesmo documento (marcador e variável da página preservados), Frame trocado para "Janeiro de 2027" e histórico avançado com `history.state.gtFrame`.
  - Enter no link focado: Frame trocado para fevereiro, com foco preservado e visível no mesmo link.
  - Filtro só por teclado (setas, Tab, Enter): Frame atualizado, `team=ops` na URL e nos links de navegação, link "Limpar filtros" presente.
  - "+4 mais" abre a agenda do dia com os 7 eventos.
- **Sem JavaScript** (`script-src 'none'`): nenhum script; link de período faz navegação HTTP completa (marcador mudou); formulário `method="get"`.
- **Ordem de foco** (20 Tabs reais): anterior, próximo, Hoje, Mês, Semana, Agenda, select, Filtrar, eventos do dia, "+4 mais". Links da agenda móvel oculta não recebem foco.
- **Overflow:** viewport real de 390, 768 e 1024 px (iframe de mesma origem): nenhum elemento além da borda; `scrollWidth = clientWidth` em mês, semana e agenda. Uma captura do Chrome headless a 390 px parecia cortada, mas era artefato da largura mínima da janela headless, refutado pela medição no viewport real.
- **Contraste dos pares de tokens usados:**

| Tema | Texto | Texto secundário | Botão de ação | Anel de foco | Borda forte |
|---|---|---|---|---|---|
| Claro (calculado a partir dos tokens) | ≥ 15,44:1 | ≥ 8,30:1 | 7,58:1 | 5,59:1 | 4,02:1 |
| Escuro (medido no Chrome e calculado) | ≥ 14,44:1 | ≥ 14,44:1 | 8,61:1 | 7,69:1 | 6,74:1 |

- Ids únicos na página; alvos nativos de pelo menos 44 px (smoke da P1).

## Integração com versões públicas

Consumidor Composer descartável, com o repositório público GitHub como única fonte do Calendar, que ainda não está no Packagist. Sem repositório local, `path` ou alias; `dev-main#c74af10`.

- **Sem UI Live:** resolveu `gouveatech/ui` 0.1.1, `assets` 0.1.0 e `design-system` 0.1.0. Mês, semana e agenda renderizados (14.005, 4.309 e 2.984 bytes); Frame em HTML simples; filtro preservado; autoload padrão e classmap autoritativo; `composer audit` limpo.
- **Com `gouveatech/ui-live:0.1.0` público:** resolveu também core 0.1.0, http 0.1.0, mvc 0.1.0 e security 0.1.1. `Frames::region` oficial com rótulos de carregamento localizados; `composer audit` limpo.

Nenhuma biblioteca homologada foi alterada.

## CI

| Run | SHA | Resultado |
|---|---|---|
| [51689056448](https://github.com/gouveatech/calendar/actions/runs/51689056448) | `c74af10` (funcional) | sucesso, 17/17: PHP 8.1–8.5 × Ubuntu/Windows, runtime mínimo em 8.1/8.5 × Ubuntu/Windows, Chrome real em Ubuntu/Windows, Code Audit e git-meta |

O resultado da CI do commit deste relatório está registrado no catálogo ADM.

## Limitações remanescentes

- Não houve teste com leitor de tela nem dispositivo físico; não há declaração de conformidade WCAG.
- O contraste do tema claro foi calculado a partir dos tokens publicados, porque o Design System só alterna o tema pelo `prefers-color-scheme` do sistema, e o sistema do ambiente está em modo escuro.
- Caracteres de inversão bidirecional são aceitos em títulos visíveis e podem reordenar o próprio texto do título. O efeito fica restrito ao item do evento e é escapado, sem execução.
- Semana começa no domingo nas duas localidades.
- A agenda de um dia não tem teto por dia: cresce linearmente até o limite de 1000 eventos (cerca de 13 MB no pior caso adversarial).
- O proprietário NTFS dos arquivos locais não foi verificado.

## Veredito

**CALENDAR P2 — APROVADO PARA RELEASE.**

SHA funcional aprovado: `c74af10f20f1afa0063bbfd3e2bcb5de9366f146`. Não foram criados tag, GitHub Release nem cadastro no Packagist.
