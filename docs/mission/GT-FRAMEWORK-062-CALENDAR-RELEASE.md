# GT-FRAMEWORK-062-CALENDAR-RELEASE

Publicação P3/P4 de `gouveatech/calendar` v0.1.0 (Onda 2, Raia 2C). Agente: Claudinho (Claude Code). Data: 24/12/2026 (horário de Brasília; 25/12 UTC).

## Retomada

- Feito e provado: tag anotada v0.1.0 → `4f38150`, GitHub Release estável, Packagist cadastrado e auto-updated com webhook único; consumidor público e regressão do pacote distribuído verdes.
- Decisão fechada: código funcional publicado = `c74af10` (aprovado na P2); `4f38150` só acrescenta documentação.
- Bloqueio: nenhum.
- Próximo passo: nenhum nesta biblioteca; o catálogo ADM conta 41 pacotes.

## Verificação inicial

- Repositório sem tags e sem Releases; `https://packagist.org/packages/gouveatech/calendar.json` retornava 404.
- `main` = `c565fa8` (relatório P2 sobre o funcional `c74af10`).
- Procedimento seguido: o mesmo da publicação do Charts (059) e da sincronização Packagist (055).

## Preparação P3

Commit `4f38150d48d5aa9876a9acc537288cd1d0cbd272` ("chore(release): prepare Calendar 0.1.0"):

- `CHANGELOG.md`: seção `0.1.0 — 2026-12-24`.
- `README.md`: versão 0.1.0, limites por dia e link para as notas.
- `SECURITY.md`: versões suportadas `0.1.x` e o limite de custo de renderização.
- `docs/RELEASE-NOTES-v0.1.0.md`: destaques, garantias, limitações (sem alegação de WCAG), verificação e requisitos.

Prova de ausência de mudança funcional e contratual: `git diff c74af10 4f38150 -- composer.json composer.lock src resources examples tests scripts phpunit.xml.dist phpstan.neon.dist .gitattributes .github` vazio. Os arquivos alterados entre os dois commits são só `CHANGELOG.md`, `README.md`, `SECURITY.md`, `docs/RELEASE-NOTES-v0.1.0.md` e `docs/mission/GT-FRAMEWORK-061-CALENDAR-AUDIT.md`.

Conferidos:
- `composer.json`: `php >=8.1 <8.6`, `gouveatech/ui ^0.1.1`, `gouveatech/assets ^0.1.0`; `gouveatech/ui-live` só em `require-dev` e `suggest`.
- LICENSE MIT; documentação de API (`docs/INTEGRATION.md`, `docs/ai/`); acessibilidade (`docs/ACCESSIBILITY.md`); exemplo distribuído `examples/basic.php`.

A CI do commit preparado ([51692247823](https://github.com/gouveatech/calendar/actions/runs/51692247823)) passou em 17/17 antes da criação da tag.

## Tag e GitHub Release

| Item | Valor |
|---|---|
| Tag | `v0.1.0`, anotada; tagger com a identidade oficial |
| Objeto da tag | `79bfd9f5b2bbc47ac064e27bceb9af73db1743bd` |
| Commit de destino | `4f38150d48d5aa9876a9acc537288cd1d0cbd272` |
| Funcional aprovado (P2) | `c74af10f20f1afa0063bbfd3e2bcb5de9366f146` |
| Release | [v0.1.0](https://github.com/gouveatech/calendar/releases/tag/v0.1.0), id 496753178, estável (nem rascunho nem pré-release), publicada em 2026-12-25T00:18:10Z |
| Workflow | `release.yml` (commit `19d798fba7764ebff388366c8a19c3f4e08075bb`) |
| Publicação | run [51692738168](https://github.com/gouveatech/calendar/actions/runs/51692738168), após a CI [51692582291](https://github.com/gouveatech/calendar/actions/runs/51692582291) 17/17 |

O workflow verifica, antes de publicar uma única vez com o token do repositório:
- que a tag é anotada e aponta para `4f38150`;
- que o diff funcional de `c74af10` até a tag e da tag até o commit da CI é vazio;
- monta o ZIP com `git archive` e o checksum.

Nos commits seguintes ele encerra sem republicar (run 51693510424). Existe uma única Release.

### Artefatos

| Artefato | Bytes | SHA-256 |
|---|---|---|
| `gouveatech-calendar-v0.1.0.zip` (Release) | 26.061 | `288ec505581b365e0fd5581af3b3c1b4249ef6d8be72787bfb511928fae1c62a` |
| `gouveatech-calendar-v0.1.0.zip.sha256` | 97 | arquivo de checksum (`sha256sum -c`: OK) |
| zipball do Packagist (`dist` de `4f38150`) | 26.117 | `3885fb896f3f20721518644d7b28c54d1d07ff95db989e67112bb825000fc4de` |

Integridade: os 20 arquivos do ZIP da Release, do zipball do Packagist e do `vendor/gouveatech/calendar` instalado são idênticos (`diff -r`) a `git archive v0.1.0`. Os tamanhos dos ZIPs diferem só pelo invólucro (prefixo de diretório e metadados do compactador).

## As seis evidências P4

1. **Cadastro Packagist.** [packagist.org/packages/gouveatech/calendar](https://packagist.org/packages/gouveatech/calendar), cadastrado pela sessão já autenticada do proprietário, com o repositório canônico `https://github.com/gouveatech/calendar`. Nenhum token ou credencial novo.
2. **Versão indexada e SHA correto.** `repo.packagist.org/p2/gouveatech/calendar.json`: `v0.1.0` com `source.reference` = `dist.reference` = `4f38150d48d5aa9876a9acc537288cd1d0cbd272` e `require` `php >=8.1 <8.6`, `gouveatech/assets ^0.1.0`, `gouveatech/ui ^0.1.1`.
3. **Auto-updated ativo.** Logo após o cadastro, a página mostrava "This package is not auto-updated". Depois do GitHub Hook Sync (`/trigger-github-sync/`, pela conexão OAuth autorizada) passou a "This package is auto-updated.". A marca só foi aceita junto com as evidências 4 e 5.
4. **Webhook funcional.**
   - Um único hook em `/settings/hooks`: id `729504756`, `https://packagist.org/api/github`, eventos push e repository_advisory.
   - Ping: depois da criação e antes de qualquer push, a lista mostrava "Last delivery was successful"; a primeira entrega de um hook novo é o ping.
   - Push: o commit `e6c32ee` foi enviado às 21:22:44 e o `dev-main` do Packagist passou a `e6c32eec122718fb4c10a2912b75f6470cae47d1` às 21:22:57, sem acionamento manual. A lista do GitHub continuou com "Last delivery was successful".
   - A página de detalhes das entregas exige o modo sudo do GitHub (código de verificação do proprietário); esse código não foi solicitado nem inserido.
5. **Instalação pública Composer.**
   - **Consumidor limpo:** projeto sem repositórios, `path`, alias ou versão dev; `composer require gouveatech/calendar:0.1.0`.
   - **Resolução:** calendar v0.1.0 (`4f38150`), ui v0.1.1 (`d1c1274`), assets v0.1.0 (`60612f4`) e design-system v0.1.0 (`45a6d4d`), todos com source = dist.
   - **Metadados:** `composer validate --strict` válido; `composer audit --locked` sem advisories.
   - **Runtime mínimo:** UI Live não é instalado.
6. **Integridade da distribuição.** Arquivos instalados idênticos à tag (ver Artefatos). A regressão do pacote publicado confirma o mesmo no CI, em cada job.

## Testes funcionais distribuídos

Smoke no consumidor público, com dados sintéticos: 16 verificações, com autoload PSR-4 padrão e com classmap autoritativo, sem e com `gouveatech/ui-live:0.1.0` público. `composer audit --locked` ficou limpo também com o UI Live.

- Visões mensal (35 células), semanal (7 dias) e agenda.
- Navegação entre períodos (mês, 7 dias, 1 dia) preservando o filtro.
- Filtro GET aplicado no servidor; ids `cal-filter-team`.
- Evento multidiário em 14, 15 e 16/12 com rótulo "Continua".
- Evento de dia inteiro criado em UTC exibido só em 25/12, com `datetime="2026-12-25"`.
- Limite de 3 por dia no mês, com "+3 mais" e link acessível para a agenda do dia com o filtro.
- Semana sem corte abaixo de 10; agenda com todos os eventos.
- Nenhum script, estilo inline ou handler.
- Frame em HTML simples sem UI Live; rótulos do runtime oficial com UI Live.

Chrome real servindo o `vendor` do consumidor, com CSP estrita:
- **UI Live oficial:** "Próximo período", filtro e "+3 mais" trocam só o Frame, no mesmo documento; o histórico registra `gtFrame: cal` e o filtro `team=ops` é preservado.
- **JavaScript desabilitado** (`script-src 'none'`): nenhum script; o formulário GET recarrega a página inteira com `team=ops` e mostra só os eventos da equipe.

## Regressão do pacote publicado

O workflow `published.yml` (commit `e6c32eec122718fb4c10a2912b75f6470cae47d1`) executa a suíte da própria tag contra `gouveatech/calendar 0.1.0` instalado do Packagist, nunca contra o código do repositório:

- instala com `composer update` estável;
- roda `validate --strict` e `audit --locked`;
- confere que a tag é anotada e aponta para `4f38150`;
- confere `source`/`dist` do lock;
- compara o `vendor` com o archive da tag (`diff -r`);
- roda PHPUnit com `--fail-on-skipped`, com autoload padrão e com classmap autoritativo.

A regressão de CSS (D8) lê `resources/` ao lado dos testes; o workflow copia a pasta `resources/` do pacote instalado, testando o arquivo distribuído sem alterar testes depois de `c74af10`.

Run [51693365846](https://github.com/gouveatech/calendar/actions/runs/51693365846): **10/10** (PHP 8.1, 8.2, 8.3, 8.4 e 8.5 × Ubuntu e Windows), 20 testes e 88 asserções por job, nenhum pulado. A mesma execução local passou: `vendor` idêntico à tag e 20/88 com os dois autoloads.

## CI

| Commit | Conteúdo | CI | Outros workflows |
|---|---|---|---|
| `4f38150` | preparação documental (alvo da tag) | [51692247823](https://github.com/gouveatech/calendar/actions/runs/51692247823) 17/17 | — |
| `19d798f` | `release.yml` | [51692582291](https://github.com/gouveatech/calendar/actions/runs/51692582291) 17/17 | Stable release 51692738168: publicou |
| `e6c32ee` | `published.yml` | [51693365868](https://github.com/gouveatech/calendar/actions/runs/51693365868) 17/17 | Regressão publicada 51693365846 10/10; Stable release 51693510424 sem republicar |

Os 17 jobs da CI cobrem:
- `composer check` em PHP 8.1 a 8.5 × Ubuntu e Windows: validate strict, lint, PHPUnit, PHPStan máximo, audit e exemplo;
- runtime mínimo sem UI Live em 8.1 e 8.5 × Ubuntu e Windows;
- Chrome real em Ubuntu e Windows;
- Code Audit e git-meta.

Code Audit (`scan`) e `git-meta` com a política do git-guard tiveram zero achados em cada commit e antes do push da tag. O resultado da CI do commit deste relatório está registrado no catálogo ADM.

## Limitações reais

- Não houve teste com leitor de tela nem dispositivo físico; não há declaração de conformidade WCAG.
- Caracteres de inversão bidirecional são aceitos em títulos e podem reordenar o próprio título (escapados, sem execução). A semana começa no domingo.
- A agenda de um dia não tem teto por dia (linear até o limite de 1000 eventos, cerca de 13 MB no pior caso adversarial).
- O detalhe das entregas do webhook exige o modo sudo do GitHub; a prova de entrega usa a lista de hooks e a sincronização observada do `dev-main`.
- O proprietário NTFS dos arquivos locais não foi verificado.

## Veredito

**CALENDAR v0.1.0 PUBLICADO E HOMOLOGADO NO PACKAGIST.**
