<?php

use RobertGDev\Toon\Toon;
use RobertGDev\Toon\Types\DecodeOptions;

describe('primitives', function () {
    it('decodes safe unquoted strings', function () {
        expect(Toon::decode('hello'))->toBe('hello');
        expect(Toon::decode('Ada_99'))->toBe('Ada_99');
    });

    it('decodes quoted strings and unescapes control characters', function () {
        expect(Toon::decode('""'))->toBe('');
        expect(Toon::decode('"line1\\nline2"'))->toBe("line1\nline2");
        expect(Toon::decode('"tab\\there"'))->toBe("tab\there");
        expect(Toon::decode('"return\\rcarriage"'))->toBe("return\rcarriage");
        expect(Toon::decode('"C:\\\\Users\\\\path"'))->toBe('C:\\Users\\path');
    });

    it('decodes unicode and emoji', function () {
        expect(Toon::decode('café'))->toBe('café');
        expect(Toon::decode('你好'))->toBe('你好');
        expect(Toon::decode('🚀'))->toBe('🚀');
        expect(Toon::decode('hello 👋 world'))->toBe('hello 👋 world');
    });

    it('decodes numbers, booleans and null', function () {
        expect(Toon::decode('42'))->toBe(42);
        expect(Toon::decode('3.14'))->toBe(3.14);
        expect(Toon::decode('-7'))->toBe(-7);
        expect(Toon::decode('true'))->toBe(true);
        expect(Toon::decode('false'))->toBe(false);
        expect(Toon::decode('null'))->toBe(null);
    });

    it('treats unquoted invalid numeric formats as strings', function () {
        expect(Toon::decode('05'))->toBe('05');
        expect(Toon::decode('007'))->toBe('007');
        expect(Toon::decode('0123'))->toBe('0123');
    });

    it('respects ambiguity quoting (quoted primitives remain strings)', function () {
        expect(Toon::decode('"true"'))->toBe('true');
        expect(Toon::decode('"false"'))->toBe('false');
        expect(Toon::decode('"null"'))->toBe('null');
        expect(Toon::decode('"42"'))->toBe('42');
        expect(Toon::decode('"-3.14"'))->toBe('-3.14');
    });
});

describe('objects (simple)', function () {
    it('parses objects with primitive values', function () {
        $toon = "id: 123\nname: Ada\nactive: true";
        expect(Toon::decode($toon))->toBe(['id' => 123, 'name' => 'Ada', 'active' => true]);
    });

    it('parses null values in objects', function () {
        $toon = "id: 123\nvalue: null";
        expect(Toon::decode($toon))->toBe(['id' => 123, 'value' => null]);
    });

    it('parses empty nested object header', function () {
        expect(Toon::decode('user:'))->toBe(['user' => []]);
    });

    it('parses quoted object values with special characters and escapes', function () {
        expect(Toon::decode('note: "a:b"'))->toBe(['note' => 'a:b']);
        expect(Toon::decode('note: "a,b"'))->toBe(['note' => 'a,b']);
        expect(Toon::decode('text: "line1\\nline2"'))->toBe(['text' => "line1\nline2"]);
        expect(Toon::decode('text: " padded "'))->toBe(['text' => ' padded ']);
        expect(Toon::decode('v: "true"'))->toBe(['v' => 'true']);
        expect(Toon::decode('v: "42"'))->toBe(['v' => '42']);
    });
});

describe('objects (keys)', function () {
    it('parses quoted keys with special characters and escapes', function () {
        expect(Toon::decode('"order:id": 7'))->toBe(['order:id' => 7]);
        expect(Toon::decode('"[index]": 5'))->toBe(['[index]' => 5]);
        expect(Toon::decode('"{key}": 5'))->toBe(['{key}' => 5]);
        expect(Toon::decode('"a,b": 1'))->toBe(['a,b' => 1]);
        expect(Toon::decode('"full name": Ada'))->toBe(['full name' => 'Ada']);
        expect(Toon::decode('"-lead": 1'))->toBe(['-lead' => 1]);
        expect(Toon::decode('" a ": 1'))->toBe([' a ' => 1]);
        expect(Toon::decode('"123": x'))->toBe(['123' => 'x']);
        expect(Toon::decode('"": 1'))->toBe(['' => 1]);
    });

    it('parses dotted keys as identifiers', function () {
        expect(Toon::decode('user.name: Ada'))->toBe(['user.name' => 'Ada']);
        expect(Toon::decode('_private: 1'))->toBe(['_private' => 1]);
        expect(Toon::decode('user_name: 1'))->toBe(['user_name' => 1]);
    });

    it('unescapes control characters in keys', function () {
        expect(Toon::decode('"line\\nbreak": 1'))->toBe(["line\nbreak" => 1]);
        expect(Toon::decode('"tab\\there": 2'))->toBe(["tab\there" => 2]);
    });
});

describe('nested objects', function () {
    it('parses deeply nested objects with indentation', function () {
        $toon = "a:\n  b:\n    c: deep";
        expect(Toon::decode($toon))->toBe(['a' => ['b' => ['c' => 'deep']]]);
    });
});

describe('arrays of primitives', function () {
    it('parses string arrays inline', function () {
        $toon = 'tags[3]: reading,gaming,coding';
        expect(Toon::decode($toon))->toBe(['tags' => ['reading', 'gaming', 'coding']]);
    });

    it('parses number arrays inline', function () {
        $toon = 'nums[3]: 1,2,3';
        expect(Toon::decode($toon))->toBe(['nums' => [1, 2, 3]]);
    });

    it('parses mixed primitive arrays inline', function () {
        $toon = 'data[4]: x,y,true,10';
        expect(Toon::decode($toon))->toBe(['data' => ['x', 'y', true, 10]]);
    });

    it('parses empty arrays', function () {
        expect(Toon::decode('items[0]:'))->toBe(['items' => []]);
    });

    it('parses quoted strings in arrays including empty and whitespace-only', function () {
        expect(Toon::decode('items[1]: ""'))->toBe(['items' => ['']]);
        expect(Toon::decode('items[3]: a,"",b'))->toBe(['items' => ['a', '', 'b']]);
        expect(Toon::decode('items[2]: " ","  "'))->toBe(['items' => [' ', '  ']]);
    });

    it('parses strings with delimiters in arrays', function () {
        expect(Toon::decode('items[3]: a,"b,c","d:e"'))->toBe(['items' => ['a', 'b,c', 'd:e']]);
        expect(Toon::decode('items[4]: x,"true","42","-3.14"'))->toBe(['items' => ['x', 'true', '42', '-3.14']]);
    });
});

describe('arrays of objects (tabular and list items)', function () {
    it('parses tabular arrays of uniform objects', function () {
        $toon = "items[2]{sku,qty,price}:\n  A1,2,9.99\n  B2,1,14.5";
        expect(Toon::decode($toon))->toBe([
            'items' => [
                ['sku' => 'A1', 'qty' => 2, 'price' => 9.99],
                ['sku' => 'B2', 'qty' => 1, 'price' => 14.5],
            ],
        ]);
    });

    it('parses nulls and quoted values in tabular rows', function () {
        $toon = "items[2]{id,value}:\n  1,null\n  2,\"test\"";
        expect(Toon::decode($toon))->toBe([
            'items' => [
                ['id' => 1, 'value' => null],
                ['id' => 2, 'value' => 'test'],
            ],
        ]);
    });

    it('parses quoted header keys in tabular arrays', function () {
        $toon = "items[2]{\"order:id\",\"full name\"}:\n  1,Ada\n  2,Bob";
        expect(Toon::decode($toon))->toBe([
            'items' => [
                ['order:id' => 1, 'full name' => 'Ada'],
                ['order:id' => 2, 'full name' => 'Bob'],
            ],
        ]);
    });

    it('parses list arrays for non-uniform objects', function () {
        $toon = "items[2]:\n"
            . "  - id: 1\n"
            . "    name: First\n"
            . "  - id: 2\n"
            . "    name: Second\n"
            . "    extra: true";
        expect(Toon::decode($toon))->toBe([
            'items' => [
                ['id' => 1, 'name' => 'First'],
                ['id' => 2, 'name' => 'Second', 'extra' => true],
            ],
        ]);
    });

    it('parses objects with nested values inside list items', function () {
        $toon = "items[1]:\n"
            . "  - id: 1\n"
            . "    nested:\n"
            . "      x: 1";
        expect(Toon::decode($toon))->toBe([
            'items' => [['id' => 1, 'nested' => ['x' => 1]]],
        ]);
    });
});

describe('arrays of arrays (primitives only)', function () {
    it('parses nested arrays of primitives', function () {
        $toon = "pairs[2]:\n  - [2]: a,b\n  - [2]: c,d";
        expect(Toon::decode($toon))->toBe(['pairs' => [['a', 'b'], ['c', 'd']]]);
    });

    it('parses empty inner arrays', function () {
        $toon = "pairs[2]:\n  - [0]:\n  - [0]:";
        expect(Toon::decode($toon))->toBe(['pairs' => [[], []]]);
    });

    it('parses mixed-length inner arrays', function () {
        $toon = "pairs[2]:\n  - [1]: 1\n  - [2]: 2,3";
        expect(Toon::decode($toon))->toBe(['pairs' => [[1], [2, 3]]]);
    });
});

describe('root arrays', function () {
    it('parses root arrays of primitives (inline)', function () {
        $toon = '[5]: x,y,"true",true,10';
        expect(Toon::decode($toon))->toBe(['x', 'y', 'true', true, 10]);
    });

    it('parses root arrays of uniform objects in tabular format', function () {
        $toon = "[2]{id}:\n  1\n  2";
        expect(Toon::decode($toon))->toBe([['id' => 1], ['id' => 2]]);
    });

    it('parses root arrays of non-uniform objects in list format', function () {
        $toon = "[2]:\n  - id: 1\n  - id: 2\n    name: Ada";
        expect(Toon::decode($toon))->toBe([['id' => 1], ['id' => 2, 'name' => 'Ada']]);
    });

    it('parses empty root arrays', function () {
        expect(Toon::decode('[0]:'))->toBe([]);
    });
});

describe('delimiter options', function () {
    it('parses primitive arrays with tab delimiter', function () {
        $toon = "tags[3\t]: reading\tgaming\tcoding";
        expect(Toon::decode($toon))->toBe(['tags' => ['reading', 'gaming', 'coding']]);
    });

    it('parses primitive arrays with pipe delimiter', function () {
        $toon = "tags[3|]: reading|gaming|coding";
        expect(Toon::decode($toon))->toBe(['tags' => ['reading', 'gaming', 'coding']]);
    });

    it('parses tabular arrays with tab delimiter', function () {
        $toon = "items[2\t]{sku\tqty\tprice}:\n  A1\t2\t9.99\n  B2\t1\t14.5";
        expect(Toon::decode($toon))->toBe([
            'items' => [
                ['sku' => 'A1', 'qty' => 2, 'price' => 9.99],
                ['sku' => 'B2', 'qty' => 1, 'price' => 14.5],
            ],
        ]);
    });

    it('parses values containing the active delimiter when quoted', function () {
        $toon = "items[3\t]: a\t\"b\\tc\"\td";
        expect(Toon::decode($toon))->toBe(['items' => ['a', "b\tc", 'd']]);
    });

    it('does not split on commas when using non-comma delimiter', function () {
        $toon = "items[2\t]: a,b\tc,d";
        expect(Toon::decode($toon))->toBe(['items' => ['a,b', 'c,d']]);
    });
});

describe('length marker option', function () {
    it('accepts length marker on primitive arrays', function () {
        expect(Toon::decode('tags[#3]: reading,gaming,coding'))->toBe(['tags' => ['reading', 'gaming', 'coding']]);
    });

    it('accepts length marker on empty arrays', function () {
        expect(Toon::decode('items[#0]:'))->toBe(['items' => []]);
    });

    it('accepts length marker on tabular arrays', function () {
        $toon = "items[#2]{sku,qty,price}:\n  A1,2,9.99\n  B2,1,14.5";
        expect(Toon::decode($toon))->toBe([
            'items' => [
                ['sku' => 'A1', 'qty' => 2, 'price' => 9.99],
                ['sku' => 'B2', 'qty' => 1, 'price' => 14.5],
            ],
        ]);
    });

    it('accepts length marker on nested arrays', function () {
        $toon = "pairs[#2]:\n  - [#2]: a,b\n  - [#2]: c,d";
        expect(Toon::decode($toon))->toBe(['pairs' => [['a', 'b'], ['c', 'd']]]);
    });
});

describe('validation and error handling', function () {
    it('throws on array length mismatch (inline primitives)', function () {
        $toon = 'tags[2]: a,b,c';
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('throws on array length mismatch (list format)', function () {
        $toon = "items[1]:\n  - 1\n  - 2";
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('throws when tabular row value count does not match header field count', function () {
        $toon = "items[2]{id,name}:\n  1,Ada\n  2";
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('throws when tabular row count does not match header length', function () {
        $toon = "[1]{id}:\n  1\n  2";
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('throws on invalid escape sequences', function () {
        expect(fn() => Toon::decode('"a\\x"'))->toThrow(RuntimeException::class);
        expect(fn() => Toon::decode('"unterminated'))->toThrow(RuntimeException::class);
    });
});

describe('strict mode: indentation validation', function () {
    it('throws when object field has non-multiple indentation', function () {
        $toon = "a:\n   b: 1"; // 3 spaces with indent=2
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('throws when list item has non-multiple indentation', function () {
        $toon = "items[2]:\n   - id: 1\n   - id: 2"; // 3 spaces
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('throws with custom indent size when non-multiple', function () {
        $toon = "a:\n   b: 1"; // 3 spaces with indent=4
        $options = new DecodeOptions(indent: 4);
        expect(fn() => Toon::decode($toon, $options))->toThrow(RuntimeException::class);
    });

    it('accepts correct indentation with custom indent size', function () {
        $toon = "a:\n    b: 1"; // 4 spaces with indent=4
        $options = new DecodeOptions(indent: 4);
        expect(Toon::decode($toon, $options))->toBe(['a' => ['b' => 1]]);
    });

    it('throws when tab character used in indentation', function () {
        $toon = "a:\n\tb: 1";
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('accepts non-multiple indentation when strict=false', function () {
        $toon = "a:\n   b: 1"; // 3 spaces with indent=2
        $options = new DecodeOptions(strict: false);
        expect(Toon::decode($toon, $options))->toBe(['a' => ['b' => 1]]);
    });
});

describe('strict mode: blank lines in arrays', function () {
    it('throws on blank line inside list array', function () {
        $toon = "items[3]:\n  - a\n\n  - b\n  - c";
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('throws on blank line inside tabular array', function () {
        $toon = "items[2]{id}:\n  1\n\n  2";
        expect(fn() => Toon::decode($toon))->toThrow(RuntimeException::class);
    });

    it('accepts blank line between root-level fields', function () {
        $toon = "a: 1\n\nb: 2";
        expect(Toon::decode($toon))->toBe(['a' => 1, 'b' => 2]);
    });

    it('ignores blank lines inside list array when strict=false', function () {
        $toon = "items[3]:\n  - a\n\n  - b\n  - c";
        $options = new DecodeOptions(strict: false);
        expect(Toon::decode($toon, $options))->toBe(['items' => ['a', 'b', 'c']]);
    });
});

describe('StdClass decoding option', function () {
    it('decodes objects as arrays by default', function () {
        $toon = "user:\n  name: Ada\n  id: 123";
        $result = Toon::decode($toon);
        
        expect($result)->toBeArray();
        expect($result)->toBe(['user' => ['name' => 'Ada', 'id' => 123]]);
    });

    it('decodes objects as StdClass when option is enabled', function () {
        $toon = "user:\n  name: Ada\n  id: 123";
        $options = new DecodeOptions(objectsAsStdClass: true);
        $result = Toon::decode($toon, $options);
        
        expect($result)->toBeInstanceOf(StdClass::class);
        expect($result->user)->toBeInstanceOf(StdClass::class);
        expect($result->user->name)->toBe('Ada');
        expect($result->user->id)->toBe(123);
    });

    it('preserves arrays when decoding with StdClass option', function () {
        $toon = "items[3]: 1,2,3";
        $options = new DecodeOptions(objectsAsStdClass: true);
        $result = Toon::decode($toon, $options);
        
        expect($result)->toBeInstanceOf(StdClass::class);
        expect($result->items)->toBeArray();
        expect($result->items)->toBe([1, 2, 3]);
    });

    it('handles mixed arrays and objects with StdClass option', function () {
        $toon = "items[2]:\n  - id: 1\n    name: First\n  - id: 2\n    name: Second";
        $options = new DecodeOptions(objectsAsStdClass: true);
        $result = Toon::decode($toon, $options);
        
        expect($result)->toBeInstanceOf(StdClass::class);
        expect($result->items)->toBeArray();
        expect($result->items[0])->toBeInstanceOf(StdClass::class);
        expect($result->items[0]->name)->toBe('First');
        expect($result->items[1])->toBeInstanceOf(StdClass::class);
        expect($result->items[1]->name)->toBe('Second');
    });

    it('handles empty objects with StdClass option', function () {
        $toon = "user:\nstatus: active";
        $options = new DecodeOptions(objectsAsStdClass: true);
        $result = Toon::decode($toon, $options);
        
        expect($result)->toBeInstanceOf(StdClass::class);
        expect($result->user)->toBeInstanceOf(StdClass::class);
        expect(get_object_vars($result->user))->toBe([]);
        expect($result->status)->toBe('active');
    });

    it('handles deeply nested StdClass structures', function () {
        $toon = "level1:\n  level2:\n    level3:\n      value: deep";
        $options = new DecodeOptions(objectsAsStdClass: true);
        $result = Toon::decode($toon, $options);
        
        expect($result)->toBeInstanceOf(StdClass::class);
        expect($result->level1)->toBeInstanceOf(StdClass::class);
        expect($result->level1->level2)->toBeInstanceOf(StdClass::class);
        expect($result->level1->level2->level3)->toBeInstanceOf(StdClass::class);
        expect($result->level1->level2->level3->value)->toBe('deep');
    });

    it('enables perfect round-trips with StdClass', function () {
        // Create original object
        $original = new StdClass();
        $original->name = 'Ada';
        $original->items = [1, 2, 3];
        
        $nested = new StdClass();
        $nested->value = 'test';
        $original->nested = $nested;
        
        // Encode
        $encoded = Toon::encode($original);
        
        // Decode with StdClass option
        $options = new DecodeOptions(objectsAsStdClass: true);
        $decoded = Toon::decode($encoded, $options);
        
        // Verify perfect round-trip
        expect($decoded)->toBeInstanceOf(StdClass::class);
        expect($decoded->name)->toBe('Ada');
        expect($decoded->items)->toBe([1, 2, 3]);
        expect($decoded->nested)->toBeInstanceOf(StdClass::class);
        expect($decoded->nested->value)->toBe('test');
        
        // Re-encode should produce identical output
        expect(Toon::encode($decoded))->toBe($encoded);
    });
});

describe('strict mode: blank lines in arrays', function () {
    it('enables perfect round-trips with numerically-indexed array', function () {
        // Create original array structure
        $original = [
            'name' => 'Ada',
            'tags' => ['php', 'testing', 'toon'],
            'nested' => [
                'items' => [1, 2, 3],
                'values' => ['a', 'b', 'c']
            ]
        ];
        
        // Encode
        $encoded = Toon::encode($original);
        
        // Decode (arrays decode as arrays by default)
        $decoded = Toon::decode($encoded);
        
        // Verify perfect round-trip
        expect($decoded)->toBeArray();
        expect($decoded['name'])->toBe('Ada');
        expect($decoded['tags'])->toBe(['php', 'testing', 'toon']);
        expect($decoded['nested'])->toBeArray();
        expect($decoded['nested']['items'])->toBe([1, 2, 3]);
        expect($decoded['nested']['values'])->toBe(['a', 'b', 'c']);
        
        // Re-encode should produce identical output
        expect(Toon::encode($decoded))->toBe($encoded);
    });

    it('enables perfect round-trips with string-keyed array', function () {
        // Create original associative array structure
        $original = [
            'user' => [
                'name' => 'Ada',
                'role' => 'admin',
                'permissions' => ['read', 'write', 'delete']
            ],
            'settings' => [
                'theme' => 'dark',
                'language' => 'en'
            ]
        ];
        
        // Encode
        $encoded = Toon::encode($original);
        
        // Decode (arrays decode as arrays by default)
        $decoded = Toon::decode($encoded);
        
        // Verify perfect round-trip
        expect($decoded)->toBeArray();
        expect($decoded['user'])->toBeArray();
        expect($decoded['user']['name'])->toBe('Ada');
        expect($decoded['user']['role'])->toBe('admin');
        expect($decoded['user']['permissions'])->toBe(['read', 'write', 'delete']);
        expect($decoded['settings'])->toBeArray();
        expect($decoded['settings']['theme'])->toBe('dark');
        expect($decoded['settings']['language'])->toBe('en');
        
        // Re-encode should produce identical output
        expect(Toon::encode($decoded))->toBe($encoded);
    });
});