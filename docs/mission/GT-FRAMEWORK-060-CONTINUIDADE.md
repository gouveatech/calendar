# GT-FRAMEWORK-060-CONTINUIDADE

## Retomada

- Feito e provado: Calendars P1 local, três visões, filtros, UI Live Frame, Assets e checks locais verdes.
- Decisão fechada: próximo marco da Onda 2, Raia 2C, é `CalendarView`; Charts P1/P2/P4 já terminou.
- Bloqueio: a conexão GitHub retorna 404 e a busca em repositórios acessíveis não encontra `gouveatech/calendar`; não há ferramenta autorizada de criação nesta sessão.
- Próximo passo: disponibilizar o repositório GitHub, fazer push normal, validar CI pública e entregar a P2 independente ao Claudinho.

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
- A matriz GitHub está preparada para PHP 8.1–8.5 em Ubuntu/Windows, incluindo execução mínima em 8.1/8.5, mas não pode ser executada publicamente sem o repositório remoto.
- Não houve teste físico nem com leitor de tela; o browser smoke não é alegado como certificação WCAG ou teste assistivo.

## Git e publicação

Commits locais:

| SHA | Conteúdo |
|---|---|
| `af540ae53f1d4fe075c6f1bf7d2e1d00c0dc4811` | Implementação P1, documentação do pacote e checks locais. |
| `e9389a12a76cf8320bb0ae6a54e483c57a0cc053` | Corrige o formato da política Code Audit para validar autoria. |
| `f67b567e7dc7c12432ca4b484c838e09d67c1947` | Registra a decisão do roadmap, as evidências iniciais e o bloqueio remoto. |
| `cc2996df3a3d426db196c03ca528d087458de367` | SHA funcional local final: UI Live opcional no runtime, lock corrigido e consumidor mínimo automatizado. |

O endereço `https://github.com/gouveatech/calendar` retornou API 404 na conexão atual, e a busca de repositórios acessíveis não retornou o pacote. Isso não permite distinguir com certeza repositório inexistente de repositório privado ou inacessível. O GitHub connector disponível oferece leitura e operações sobre repositórios existentes, mas não criação; o `gh` CLI não está instalado. Não foi tentado push para o remoto que a conexão não resolve.

Em consequência, estes itens permanecem **não executados e não alegados**: push do pacote, CI pública, auditoria independente P2, tag, GitHub Release, cadastro no Packagist e homologação pública. O bloqueio é o estado do repositório remoto não resolvido pela conexão e a ausência de uma operação autorizada de criação disponível nesta sessão.

## Próxima etapa

Depois de o repositório `gouveatech/calendar` existir, integrar qualquer commit remoto com `pull --ff-only`, enviar os commits locais por push normal e confirmar a CI completa. Com a P1 publicada e verde, entregar a auditoria independente P2 ao Claudinho. Manter release e Packagist para as fases posteriores do roadmap.
