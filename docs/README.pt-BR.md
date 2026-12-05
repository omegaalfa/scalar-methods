<p align="center">
  <img src="../.github/assets/banner.svg" alt="omegaalfa/scalar-methods: vocabulário escalar tipado e pipe-first para PHP" width="100%">
</p>

# omegaalfa/scalar-methods

![CI](https://github.com/omegaalfa/scalar-methods/actions/workflows/ci.yml/badge.svg)
![PHP](https://img.shields.io/badge/PHP-8.5%2B-777BB4?logo=php&logoColor=white)
![Licença](https://img.shields.io/badge/licença-MIT-blue.svg)

> Valores nativos do PHP, vocabulário escalar coerente e pipelines que leem como transformações.

`omegaalfa/scalar-methods` é uma API funcional com 80 métodos públicos para
compor operações sobre strings, arrays, inteiros, floats, booleanos e números
em PHP. Ela fornece um vocabulário semelhante a métodos sem transformar
valores nativos em objetos.

```php
use Omegaalfa\ScalarMethods\Str;

$output = '  Hello World.../  '
    |> Str::trim(...)
    |> Str::replace(' ', '-')
    |> Str::replace(['.', '/', '…'], '')
    |> Str::toLower(...)
    |> Str::append('.html');

// hello-world.html
```

## Por que esta biblioteca existe

A biblioteca padrão do PHP é poderosa, mas suas funções escalares acumulam
nomes, ordens de argumentos e pressupostos diferentes sobre bytes e Unicode.
A aplicação parcial de funções do PHP 8.6 torna a composição mais curta, mas
não define um vocabulário escalar consistente.

Este pacote fornece esse vocabulário em userland. O pipe é apenas o mecanismo
de composição. Os valores continuam sendo valores, os retornos continuam
sendo tipos nativos e callables da aplicação podem participar do mesmo
pipeline.

Referências de design:

- [RFC de Partial Function Application v2](https://wiki.php.net/rfc/partial_function_application_v2)
- [RFC de Scalar Extension Methods](https://wiki.php.net/rfc/extension_methods_scalars)

## Princípios de design

- **Pipe-first:** o receiver é sempre o primeiro valor lógico.
- **Valores nativos:** sem wrappers, proxies, reflection, métodos mágicos ou estado global.
- **Composição tipada:** métodos unários são first-class callables; operações configuradas retornam `Closure` tipadas.
- **Unicode explícito:** operações orientadas a bytes e UTF-8 têm nomes diferentes.
- **Erros previsíveis:** promoção numérica e comportamento excepcional nativos são preservados quando apropriado.
- **Zero dependências em runtime:** Composer é usado para instalação e ferramentas de desenvolvimento.

## Requisitos

- PHP `^8.5`.
- `mbstring` é opcional.
- `intl` é opcional e não é exigida pela API principal.

O pacote exige PHP 8.5 porque sua interface principal usa o operador pipe
nativo. PHP 8.6 é suportado e incluído na CI para interoperabilidade com PFA.

```bash
composer require omegaalfa/scalar-methods
```

## Início rápido

Em um checkout limpo:

```bash
git clone https://github.com/omegaalfa/scalar-methods.git
cd scalar-methods
composer install
composer test
```

O pacote é distribuído sob a licença MIT. Consulte [`LICENSE`](../LICENSE).

## API resumida

| Família | Operações unárias | Operações configuradas |
| --- | --- | --- |
| `Str` | `trim`, `toLower`, `toUpper`, `length`, `isEmpty`, métodos Unicode | `contains`, `startsWith`, `endsWith`, `replace`, `append`, `prepend`, `repeat`, `removePrefix`, `removeSuffix`, `substring`, `split`, `pad` |
| `Arr` | `count`, `isEmpty`, `isList`, `first`, `last`, `values`, `keys` | `contains`, `hasKey`, `find`, `findKey`, `any`, `all`, `map`, `filter`, `reduce`, `get`, `join`, `prepend`, `append`, `slice`, `reverse` |
| `Ints` | `abs`, `negate`, `increment`, `decrement`, `isEven`, `isOdd`, `isZero`, `toFloat` | `add`, `subtract`, `multiply`, `divide`, `modulo`, `clamp` |
| `Floats` | `abs`, `negate`, `isFinite`, `isNaN`, `isInfinite`, `toInt` | `add`, `subtract`, `multiply`, `divide`, `clamp`, `round` |
| `Num` | `isInt`, `isFloat`, `toString`, `abs` | `minimum`, `maximum` |
| `Bools` | `not`, `toInt`, `toString` | `andWith`, `orWith`, `xorWith` |

Os contratos completos estão em [`docs/API-DESIGN.md`](API-DESIGN.md).

## Exemplos completos da API

Os exemplos abaixo cobrem todos os métodos públicos. Operações configuradas
são mostradas com o receiver aplicado imediatamente; as closures retornadas
podem ser reutilizadas ou passadas ao pipe.

### `Str`

```php
use Omegaalfa\ScalarMethods\Str;

Str::trim('  php  ');                         // 'php'
Str::toLower('PHP');                          // 'php'
Str::toUpper('php');                          // 'PHP'
Str::length('php');                           // 3 (bytes)
Str::isEmpty('');                             // true
Str::toLowerUnicode('ÁRVORE');                // 'árvore' (mbstring)
Str::toUpperUnicode('árvore');                // 'ÁRVORE' (mbstring)
Str::unicodeLength('árvore');                 // 6 (mbstring)
Str::contains('php')('php moderno');          // true
Str::startsWith('php')('php 8.5');             // true
Str::endsWith('.php')('index.php');            // true
Str::replace(' ', '-')('olá mundo');           // 'olá-mundo'
Str::append('.html')('index');                 // 'index.html'
Str::prepend('/var/')('www');                  // '/var/www'
Str::repeat(3)('ab');                          // 'ababab'
Str::removePrefix('v1-')('v1-users');          // 'users'
Str::removeSuffix('.tmp')('cache.tmp');       // 'cache'
Str::substring(1, 3)('abcdef');                // 'bcd'
Str::split(',', 2)('a,b,c');                   // ['a', 'b,c']
Str::pad(5, '0', STR_PAD_LEFT)('42');          // '00042'
```

### `Arr`

```php
use Omegaalfa\ScalarMethods\Arr;

$items = ['first' => 1, 7 => 2, 9 => null];

Arr::count($items);                            // 3
Arr::isEmpty([]);                              // true
Arr::isList([10, 20]);                         // true
Arr::first($items);                            // 1
Arr::last($items);                             // null
Arr::contains(2)($items);                      // true
Arr::hasKey(9)($items);                        // true, inclusive com null
Arr::find(static fn (mixed $v): bool => $v === 2)($items); // 2
Arr::findKey(static fn (mixed $v): bool => $v === 2)($items); // 7
Arr::any(static fn (mixed $v): bool => $v === 2)($items); // true
Arr::all(static fn (mixed $v): bool => $v !== null)($items); // false
Arr::map(static fn (int $v): int => $v * 2)(['a' => 2]); // ['a' => 4]
Arr::filter(static fn (mixed $v): bool => $v !== null)($items); // preserva chaves
Arr::reduce(static fn (int $carry, int $v): int => $carry + $v, 0)([1, 2, 3]); // 6
Arr::get('missing', 'fallback')($items);      // 'fallback'
Arr::values($items);                           // [1, 2, null]
Arr::keys($items);                             // ['first', 7, 9]
Arr::join('|')([1, 2, 3]);                    // '1|2|3'
Arr::prepend(0)([1, 2]);                       // [0, 1, 2]
Arr::append(3)([1, 2]);                        // [1, 2, 3]
Arr::slice(1, 1, true)([10, 20, 30]);          // [1 => 20]
Arr::reverse(true)([10, 20]);                  // [1 => 20, 0 => 10]
```

### `Ints`

```php
use Omegaalfa\ScalarMethods\Ints;

Ints::abs(-4);                                  // 4
Ints::negate(4);                                // -4
Ints::increment(4);                             // 5
Ints::decrement(4);                             // 3
Ints::isEven(4);                                // true
Ints::isOdd(5);                                 // true
Ints::isZero(0);                                // true
Ints::toFloat(4);                              // 4.0
Ints::add(2)(4);                                // 6
Ints::subtract(2)(4);                           // 2
Ints::multiply(2)(4);                           // 8
Ints::divide(2)(5);                             // 2.5
Ints::modulo(3)(10);                            // 1
Ints::clamp(0, 10)(12);                         // 10
```

### `Floats`

```php
use Omegaalfa\ScalarMethods\Floats;

Floats::abs(-4.5);                              // 4.5
Floats::negate(4.5);                            // -4.5
Floats::isFinite(4.5);                          // true
Floats::isNaN(NAN);                             // true
Floats::isInfinite(INF);                       // true
Floats::toInt(4.9);                             // 4
Floats::add(0.5)(4.0);                          // 4.5
Floats::subtract(0.5)(4.0);                     // 3.5
Floats::multiply(2.0)(4.0);                     // 8.0
Floats::divide(2.0)(5.0);                       // 2.5
Floats::clamp(0.0, 10.0)(12.0);                // 10.0
Floats::round(2)(1.235);                        // 1.24
```

### `Num`

```php
use Omegaalfa\ScalarMethods\Num;

Num::isInt(4);                                  // true
Num::isFloat(4.5);                              // true
Num::toString(4.5);                             // '4.5'
Num::abs(-4.5);                                 // 4.5
Num::minimum(10)(12);                           // 10
Num::maximum(10)(12);                           // 12
```

### `Bools`

```php
use Omegaalfa\ScalarMethods\Bools;

Bools::not(false);                             // true
Bools::andWith(true)(true);                    // true
Bools::orWith(false)(true);                    // true
Bools::xorWith(true)(false);                   // true
Bools::toInt(true);                            // 1
Bools::toString(false);                        // '0'
```

## Padrões de composição

Métodos unários podem ser usados no pipe ou em funções como `array_map()`:

```php
use Omegaalfa\ScalarMethods\Str;

$titles = array_map(Str::toUpper(...), ['one', 'two', 'three']);

$slug = '  Functional PHP  '
    |> Str::trim(...)
    |> Str::toLower(...)
    |> Str::replace(' ', '-');
```

Operações configuradas recebem opções e retornam uma closure para o valor:

```php
use Omegaalfa\ScalarMethods\Arr;
use Omegaalfa\ScalarMethods\Str;

$hasError = Str::contains('error')($message);
$hasAdmin = Arr::contains('admin')($roles);
$isHtml = Str::endsWith('.html')($path);
```

Famílias diferentes podem ser compostas sem wrappers:

```php
use Omegaalfa\ScalarMethods\Arr;
use Omegaalfa\ScalarMethods\Ints;
use Omegaalfa\ScalarMethods\Str;

$result = [' 10 ', '20', '30']
    |> Arr::values(...)
    |> (static fn (array $items): array => array_map(Str::trim(...), $items))
    |> (static fn (array $items): int => array_sum(array_map(static fn (string $item): int => (int) $item, $items)))
    |> Ints::multiply(2);
```

## Semântica de strings

`length()`, `toLower()` e `toUpper()` são explicitamente orientados a bytes.
`unicodeLength()`, `toLowerUnicode()` e `toUpperUnicode()` exigem a extensão
nativa `mbstring` e nunca fazem fallback silencioso para bytes. Sem ela,
lançam `LogicException`; polyfills do Composer não contam como a extensão nativa.
Quando `mbstring` está disponível, UTF-8 inválido é rejeitado com
`InvalidArgumentException`; operações orientadas a bytes não validam a codificação.

## Semântica numérica e de arrays

- Overflow de inteiros segue a promoção nativa do PHP para `float`.
- `Ints` possui receiver inteiro, mas seus operandos aritméticos aceitam
  `int|float` e podem retornar `float`, `NaN` ou infinito pela promoção nativa
  do PHP; não é um namespace de aritmética estritamente inteira.
- Divisão e módulo por zero lançam `DivisionByZeroError`.
- Limites inválidos lançam `InvalidArgumentException`.
- `NaN` e infinitos continuam sendo valores nativos de ponto flutuante;
  `Floats::clamp()` preserva um receiver `NaN`, rejeita limites `NaN` e aceita
  limites infinitos ordenados.
- `Arr::contains()` usa comparação estrita.
- `Arr::map()` e `Arr::filter()` recebem somente valores e preservam todas as
  chaves, inclusive chaves numéricas esparsas.
- `Arr::map()`, `Arr::filter()` e `Arr::reduce()` usam loops explícitos para
  preservar a validação de argumentos sob `strict_types` e a propagação de
  exceções de uma chamada direta ao callback.
- `Arr::filter()` exige que o predicado retorne `bool`; outros tipos lançam
  `TypeError`.
- `Arr::reduce()` exige um acumulador inicial e o retorna para arrays vazios.
- `Arr::get()` distingue chave ausente de chave existente com valor `null`.
- `Arr::first()` e `Arr::last()` retornam `null` em arrays vazios.
- `Floats::toInt()` trunca valores finitos representáveis e lança
  `RangeException` para `NaN`, infinitos e valores fora do intervalo inteiro da
  plataforma.
- `Num::minimum()` e `maximum()` propagam `NaN` de qualquer operando. Quando os
  dois operandos são zero, o mínimo retorna `-0.0` e o máximo retorna `0.0`.
- Chaves seguem o PHP, incluindo `preserveKeys` em slicing e reversão.

## PFA do PHP 8.6 e futuros métodos escalares

PFA é útil para atrasar argumentos de callables existentes. Esta biblioteca
continua útil porque padroniza nomes, posição do receiver, retornos e composição
entre famílias. Ela não emula PFA nem sintaxe especulativa de extensões
escalares.

A RFC de métodos escalares descreve um mecanismo de linguagem e deixa o
vocabulário para userland. Estes contratos podem ser usados por uma futura
implementação nativa sem exigir objetos wrapper hoje.

## Qualidade e reprodução

```bash
composer test
composer run quality:stan
composer run quality:cs
composer run test-coverage
composer run quality:mutation
composer run quality:mutation:php85
composer validate --strict
```

Os scripts exigem pelo menos 95% de cobertura de linhas, 90% de mutation
score e 100% de mutation code coverage. A regressão isolada sem `mbstring` é
executada separadamente porque PHPUnit/Xdebug não mescla cobertura de
subprocessos.

Benchmark com warmup, sete amostras, mediana/p95 e medições separadas de
criação, execução reutilizada e recriação com execução:

```bash
php8.5 benchmarks/strings.php 100000
php8.6 benchmarks/strings.php 100000
```

Os cenários reutilizáveis nativo e Scalar Methods retêm estruturas equivalentes:
quatro etapas e uma closure de pipeline. O cenário de pipe inline tem uma única
callable e é reportado separadamente. A saída mede o container de etapas, a
closure de pipeline, o pipeline completo retido, o pico e a memória após a
liberação. Os tempos são microsegundos por operação, com mediana e p95.
Reutilize a closure retornada quando uma operação configurada for usada mais de
uma vez; criar `Str::replace(...)` dentro do loop mede o custo de construção e
aloca uma nova closure a cada iteração.

Symfony String e Laravel Stringable são comparações opcionais quando instalados.
PFA só aparece no PHP 8.6 ou superior. Os números dependem da máquina e da
versão do PHP; execute as duas versões no ambiente-alvo.

`benchmarks/arrays.php` isola cada operação, formato, tamanho e implementação
em um subprocesso, mede retenção e memória após a liberação e usa um warmup
com cinco amostras. O padrão é de 100.000 iterações.

Para reproduzir o Infection no PHP 8.5 com `mbstring` e Xdebug, use
`composer run quality:mutation:php85`. O comando cria um container Debian
isolado com o runtime normal de extensões compartilhadas e um segundo binário
PHP 8.5 compilado sem `mbstring` para o teste explícito sem a extensão. Os
relatórios são gravados em `/tmp/scalar-methods-infection-reports`, fora da
árvore do projeto.

## Documentação

- [API e contratos](API-DESIGN.md)
- [Auditoria de performance e memória](PERFORMANCE-AUDIT.md)
- [README em inglês](../README.md)

## Status e escopo

O projeto prioriza uma API pequena e explícita em vez de aliases para todas as
funções da biblioteca padrão. Operações são adicionadas quando melhoram a
composição ou esclarecem uma inconsistência nativa; abstrações especulativas
estão fora do escopo.

## Licença

MIT
