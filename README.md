# TOON PHP

A pure PHP implementation of TOON - A human-readable data serialization format.

This is a standalone PHP library with **no dependencies**. For Laravel integration, see the [toon/laravel](../laravel) package.

## Installation

```bash
composer require robertgdev/php-toon
```

## Usage

### Encoding

```php
use RobertGDev\Toon\Toon;
use RobertGDev\Toon\Types\EncodeOptions;

// Simple encoding
$data = ['name' => 'Ada', 'age' => 30, 'active' => true];
$encoded = Toon::encode($data);
// Output: name: Ada\nage: 30\nactive: true

// With options
$options = new EncodeOptions(
    indent: 4,              // Number of spaces per indentation level
    delimiter: "\t",        // Delimiter for arrays (comma, tab, or pipe)
    lengthMarker: '#'       // Add # prefix to array lengths
);
$encoded = Toon::encode($data, $options);
```

### Decoding

```php
use RobertGDev\Toon\Toon;
use RobertGDev\Toon\Types\DecodeOptions;

// Simple decoding
$toonString = "name: Ada\nage: 30\nactive: true";
$decoded = Toon::decode($toonString);
// Output: ['name' => 'Ada', 'age' => 30, 'active' => true]

// With options
$options = new DecodeOptions(
    indent: 4,      // Number of spaces per indentation level
    strict: false   // Disable strict validation
);
$decoded = Toon::decode($toonString, $options);
```

## Features

- **Pure PHP 8.1+**: No dependencies, works in any PHP project
- **Primitives**: Strings, numbers, booleans, null
- **Objects**: Nested key-value structures with dot notation support
- **Arrays**: Inline primitive arrays, tabular object arrays, and nested arrays
- **Flexible Delimiters**: Support for comma, tab, and pipe delimiters
- **Strict Mode**: Optional validation for array lengths and indentation
- **Length Markers**: Optional # prefix for array lengths
- **Unicode Support**: Full support for UTF-8 strings and emoji

## Testing

Run tests using Pest:

```bash
composer test
```

Or using PHPUnit directly:

```bash
./vendor/bin/pest
```

## Examples

### Simple Object

**Using Associative Arrays:**
```php
$data = [
    'name' => 'Ada Lovelace',
    'born' => 1815,
    'contributions' => ['mathematics', 'computing']
];

echo Toon::encode($data);
```

Output:
```
name: Ada Lovelace
born: 1815
contributions[2]: mathematics,computing
```

**Using StdClass (Recommended for clarity):**
```php
$data = new StdClass();
$data->name = 'Ada Lovelace';
$data->born = 1815;
$data->contributions = ['mathematics', 'computing'];

echo Toon::encode($data);
```

Output (identical):
```
name: Ada Lovelace
born: 1815
contributions[2]: mathematics,computing
```

### Nested Objects

**Using Associative Arrays:**
```php
$data = [
    'user' => [
        'id' => 123,
        'profile' => [
            'name' => 'Ada',
            'email' => 'ada@example.com'
        ]
    ]
];

echo Toon::encode($data);
```

Output:
```
user:
  id: 123
  profile:
    name: Ada
    email: ada@example.com
```

**Using StdClass (Recommended for clarity):**
```php
$profile = new StdClass();
$profile->name = 'Ada';
$profile->email = 'ada@example.com';

$user = new StdClass();
$user->id = 123;
$user->profile = $profile;

$data = new StdClass();
$data->user = $user;

echo Toon::encode($data);
```

Output (identical):
```
user:
  id: 123
  profile:
    name: Ada
    email: ada@example.com
```

### Tabular Data

```php
$data = [
    'products' => [
        ['id' => 1, 'name' => 'Widget', 'price' => 9.99],
        ['id' => 2, 'name' => 'Gadget', 'price' => 14.99],
    ]
];

echo Toon::encode($data);
```

Output:
```
products[2]{id,name,price}:
  1,Widget,9.99
  2,Gadget,14.99
```

## API Reference

### Toon::encode()

Encode PHP data to TOON format.

```php
public static function encode(mixed $input, ?EncodeOptions $options = null): string
```

### Toon::decode()

Decode TOON format to PHP data.

```php
public static function decode(string $input, ?DecodeOptions $options = null): mixed
```

### EncodeOptions

```php
new EncodeOptions(
    int $indent = 2,                    // Spaces per indent level
    string $delimiter = ',',            // Array delimiter: ',', "\t", or '|'
    string|false $lengthMarker = false  // Use '#' or false
)
```

### DecodeOptions

```php
new DecodeOptions(
    int $indent = 2,                      // Spaces per indent level
    bool $strict = true,                  // Enable strict validation
    bool $objectsAsStdClass = false       // Decode objects as StdClass
)
```

## Differences from JavaScript Version

### Array vs Object Ambiguity

PHP has a fundamental difference from JavaScript: **empty arrays `[]` are ambiguous** and can represent both empty objects `{}` and empty arrays `[]`.

**JavaScript Distinction:**
```javascript
const obj = {};        // Empty object
const arr = [];        // Empty array
```

**PHP Ambiguity:**
```php
$both = [];            // Could be object OR array!
```

### How This Is Handled

**1. Using StdClass for Objects (Recommended)**

To avoid ambiguity, use `StdClass` for objects:

```php
$obj = new StdClass();  // Clearly an object
$arr = [];              // Clearly an array
```

**2. Encoding Behavior**

- **StdClass objects** → Always encoded as objects
- **Sequential arrays** (`[0 => 'a', 1 => 'b']`) → Always encoded as arrays with `[n]:`
- **Associative arrays** (`['key' => 'value']`) → Encoded as objects with `key:`
- **Empty `[]` at root** → Treated as empty object (returns `''`)
- **Empty `[]` in object values** → Detected by context based on semantic intent

**3. Decoding Behavior**

By default, objects decode to associative arrays:

```php
$toon = "user:\n  name: Ada";
$decoded = Toon::decode($toon);
// Result: ['user' => ['name' => 'Ada']]
```

Enable `objectsAsStdClass` for perfect round-trips:

```php
$options = new DecodeOptions(objectsAsStdClass: true);
$decoded = Toon::decode($toon, $options);
// Result: StdClass object with $decoded->user->name === 'Ada'
```

### Best Practices

✅ **DO**: Use `StdClass` for objects to avoid ambiguity
```php
$user = new StdClass();
$user->name = 'Ada';
```

✅ **DO**: Use sequential arrays for lists
```php
$items = [1, 2, 3];
```

✅ **DO**: Use `objectsAsStdClass` option for perfect encode/decode round-trips
```php
$encoded = Toon::encode($stdClassObj);
$decoded = Toon::decode($encoded, new DecodeOptions(objectsAsStdClass: true));
// $decoded === $stdClassObj structure
```

❌ **AVOID**: Mixing empty `[]` where object/array distinction matters
```php
// Ambiguous - is 'data' an empty object or array?
$data = ['user' => [], 'items' => []];

// Clear - use StdClass for objects
$data = ['user' => new StdClass(), 'items' => []];
```

## Framework Integration

### Laravel Integration

For Laravel projects, use the [toon/laravel](../laravel) package which provides:

- **Publishable Configuration**: Customize defaults via `config/toon.php`
- **Environment Variables**: Configure via `.env` (e.g., `TOON_ENCODE_INDENT=4`)
- **Artisan Command**: `php artisan toon:convert` for file conversion
- **Service Provider**: Auto-registration and config publishing
- **Facade**: Use `Toon::encode()` and `Toon::decode()` anywhere

**Publish Config:**
```bash
php artisan vendor:publish --tag=toon-config
```

**Example `.env`:**
```env
TOON_ENCODE_DELIMITER=\t
TOON_DECODE_OBJECTS_AS_STDCLASS=true
```

See [toon/laravel documentation](../laravel) for details.

### Symfony Integration

For Symfony projects, use the [toon/symfony](../symfony) bundle which provides:

- **Bundle Configuration**: Configure via `config/packages/toon.yaml`
- **Environment Variables**: Configure via Symfony's `%env()%` syntax
- **Console Command**: `bin/console toon:convert` for file conversion
- **Dependency Injection**: Auto-registered service in the container
- **Service Autowiring**: Inject `Toon\Symfony\Toon` in your services

**Example Configuration:**
```yaml
# config/packages/toon.yaml
toon:
    encode:
        indent: 4
        delimiter: '\t'
        length_marker: '#'
    decode:
        strict: true
        objects_as_std_class: false
```

**With Environment Variables:**
```yaml
toon:
    encode:
        indent: '%env(int:TOON_ENCODE_INDENT)%'
```

**Usage in Services:**
```php
use RobertGDev\Toon\Symfony\Toon;

class MyService
{
    public function __construct(private Toon $toon) {}

    public function convert(array $data): string
    {
        return $this->toon->encode($data); // Uses config defaults
    }
}
```

See [toon/symfony documentation](../symfony) for details.

## License

MIT License