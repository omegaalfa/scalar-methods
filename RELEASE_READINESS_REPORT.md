# Release Readiness Report

## 1.0.0-rc.1 — GO CONDITIONED ON REMOTE CI

Auditoria final somente leitura de omegaalfa/scalar-methods, executada em
2026-12-05 com a metodologia Claude-BugHunter. Nenhuma operação Git foi
executada e nenhuma release foi publicada.

## Parecer executivo

Os 80 métodos públicos foram contabilizados, os contratos principais têm
testes, PHPStan está no nível máximo, a matriz CI declara PHP 8.5 e 8.6 e as
dependências de runtime estão limitadas ao PHP.

Os bloqueadores identificados na auditoria anterior foram corrigidos: o
CHANGELOG.md foi criado, as exclusões de distribuição foram configuradas em
composer.json e .gitattributes, e ZIP/TAR foram inspecionados. Não há
bloqueador local restante. O parecer é GO condicionado à execução remota da CI;
essa execução não pode ser comprovada a partir deste ambiente.

Riscos residuais: 25 mutantes permanecem equivalentes em 64-bit ou condicionais
a 32-bit, todos classificados no relatório de correção; a matriz completa de
arrays foi smoke-testada com 1.000
iterações, enquanto cenários representativos usaram 100.000.

## Instruções e escopo da auditoria

Não foi encontrado AGENTS.md ou CLAUDE.md aplicável dentro do projeto
scalar-methods; instruções de outros projetos não foram importadas. A
metodologia Claude-BugHunter foi lida e aplicada como auditoria autorizada,
evidence-driven e somente leitura.

## Checklist

| Área | Evidência | Resultado |
| --- | --- | --- |
| API pública | Reflection: Arr 22, Bools 6, Floats 12, Ints 14, Num 6, Str 20 | PASS — 80 |
| Contratos funcionais | Classes finais, estáticas, closures unárias e tipos nativos | PASS |
| Arr::map() | Loop explícito, preserva chaves, passa somente valor e propaga exceções | PASS |
| Arr::filter() | Retorno não booleano gera TypeError; chaves preservadas | PASS |
| Arr::reduce() | Acumulador obrigatório; array vazio retorna o inicial; PHPDoc correto | PASS |
| Arr::join() | Delegação direta a implode(), com warnings/exceções nativos | PASS |
| Unicode | mbstring explícita; UTF-8 inválido rejeitado; bytes separados | PASS |
| Strict types/generics | declare(strict_types=1), PHPStan máximo e callbacks testados | PASS |
| PHP 8.5/8.6 | PHPUnit, PHPStan e CS-Fixer concluídos nos dois ambientes | PASS |
| Runtime dependencies | composer.json exige somente php: ^8.5 | PASS |
| PSR-4/autoload | Namespace de produção e autoload-dev corretos | PASS |
| Composer | composer validate --strict passa em 8.5 e 8.6 | PASS |
| LICENSE | MIT presente, titular omegaalfa, ano 2026 | PASS |
| CHANGELOG | Keep a Changelog, SemVer e somente o histórico inicial conhecido | PASS |
| Versão | Não há campo version; depende da tag/processo de publicação | WARN — P2 |
| CI | Matriz 8.5/8.6, jobs fast/full e extensões declaradas | PASS estático |
| Benchmarks | Warmup, mediana, p95, µs/op, subprocessos e memória | PASS metodológico |
| Archive | ZIP/TAR contêm somente gitattributes, changelog, licença, README, composer.json, docs e src | PASS |

## Inventário dos métodos

Reflection confirmou:

| Classe | Métodos |
| --- | ---: |
| Arr | 22 |
| Bools | 6 |
| Floats | 12 |
| Ints | 14 |
| Num | 6 |
| Str | 20 |
| Total | 80 |

Foram revalidados os pontos de maior risco: minimum()/maximum() são pairwise;
Floats::clamp() preserva NaN no valor e rejeita limites inválidos; Arr::get()
e hasKey() distinguem ausência de null; Arr::filter() exige booleano estrito;
e Arr::map() usa chamada direta do callback para preservar valor único,
strict_types, chaves e propagação de exceções.

O PHPDoc de reduce() usa array<array-key, TValue>, TAccumulator como
acumulador e retorno TAccumulator. PHPStan passou no código e no arquivo de
inferência.

## Mutação

Os 25 mutantes sobreviventes foram classificados individualmente no
`SEMANTIC_CONTRACT_FIX_REPORT.md`. Eles estão em `Floats::toInt()` e `Ints`:
seis são equivalentes no domínio 64-bit, dois diferem em 32-bit e os 17 de
`Ints` são equivalentes em 64-bit, mas diferem em uma plataforma 32-bit. Os
mutantes não equivalentes de `Num` foram mortos pelos novos testes.

| Ambiente | Gerados | Mortos | Escaparam | Erros | MSI | Mutation code coverage |
| --- | ---: | ---: | ---: | ---: | ---: | ---: |
| PHP 8.6 | 324 | 299 | 25 | 0 | 92,28% | 100% |
| PHP 8.5 isolado | 321 | 296 | 25 | 0 | 92,21% | 100% |

`composer run quality:mutation:php85` executou o container sem caminhos de
extensões do host e validou o subprocesso com um PHP separado sem `mbstring`.
O comando passou o gate com 92,21% MSI e 100% de mutation code coverage. Os 25
mutantes sobreviventes foram classificados individualmente no relatório de
correção; não foram excluídos artificialmente.

## Validação executada

- PHPUnit PHP 8.5: 45 testes, 240 assertions, 4 skips de PFA/portabilidade.
- PHPUnit PHP 8.6: 45 testes, 249 assertions, 1 skip de portabilidade.
- Cobertura PHP 8.5: 96,81% linhas.
- Cobertura PHP 8.6: 98,40% linhas.
- PHPStan nível máximo: passou em 8.5 e 8.6.
- PHP-CS-Fixer dry-run: passou em 8.5 e 8.6.
- composer validate --strict: passou em 8.5 e 8.6.
- Infection PHP 8.6: 324 mutantes, MSI 92,28%, cobertura de mutação 100%, sem
  erros, timeouts ou exclusões. PHP 8.5 isolado: 321 mutantes, MSI 92,21%,
  cobertura de mutação 100%, sem erros, timeouts ou exclusões.
- Instalação limpa do ZIP: Composer install --no-dev e autoload/API passaram
  em PHP 8.5 e 8.6; o pacote instalado contém 6 arquivos de src/ e nenhuma
  dependência de produção.

O teste Unicode sem mbstring roda em subprocesso com php -n e valida o
contrato, mas suas linhas não são mescladas automaticamente na cobertura
principal. É limitação de medição, não falha funcional.

## Benchmarks

strings.php e arrays.php isolam cenários em processos filhos. As métricas são
mediana e p95 em µs/op. Memória é medida em bytes de memória Zend-managed e
separa closure, retenção, pico e memória após liberação. Arrays cobrem listas,
associativos e esparsos, tamanhos 4 e 100, criação, reuso e recriação; PFA
somente no PHP 8.6.

A matriz completa de arrays foi executada com 1.000 iterações. Com 100.000,
foram executados cenários representativos em processos independentes em PHP
8.5 e 8.6. A matriz integral de 100k não foi concluída nesta validação.

## Distribuição do pacote

composer archive --format=zip e --format=tar foram gerados e auditados.

- ZIP: 94.153 bytes, 17 entradas.
- TAR: 104.960 bytes, 17 entradas.
- Ambos contêm somente .gitattributes, CHANGELOG.md, LICENSE, README.md,
  composer.json, docs/ e src/.
- Ambos não contêm vendor/, tests/, tools/, benchmarks/, coverage/,
  .infection/, .idea/, .github/, logs, caches, composer.lock ou o relatório
  interno de release.

Também foi executado git check-attr: os diretórios e arquivos de desenvolvimento
estão marcados com export-ignore em .gitattributes, enquanto src/, docs/,
README.md, LICENSE e composer.json permanecem exportáveis.

## Riscos e ações obrigatórias

### Bloqueadores corrigidos

- archive.exclude no composer.json e export-ignore no .gitattributes foram
  configurados.
- CHANGELOG.md foi adicionado para 1.0.0-rc.1 sem inventar histórico anterior.
- A tabela de benchmark duplicada foi corrigida com medições isoladas atuais.

### Riscos restantes

- Confirmar uma execução real do workflow GitHub Actions em ambos os jobs e
  versões; somente a configuração e equivalentes locais foram validados.
- Confirmar a execução remota da CI e, se necessário, validar a política
  explícita para arquiteturas PHP 32-bit.
- Executar a matriz integral de arrays com 100.000 iterações quando o tempo de
  CI permitir.

## Critério de saída para GO

1. Archive limpo e verificado: concluído.
2. CHANGELOG.md presente: concluído.
3. Documentação de benchmark corrigida: concluído.
4. Todos os quality gates repetidos após as correções: concluído; Infection
   PHP 8.5 e 8.6 passaram com MSI acima de 92%.
5. Workflow CI 8.5/8.6 concluído em execução remota: pendente.
6. Confirmação dos mesmos 80 métodos e métricas de mutação, sem exclusões:
   concluído.

**Conclusão atual: GO técnico condicionado à execução remota bem-sucedida da CI
para `1.0.0-rc.1`.**
