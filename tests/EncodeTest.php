<?php

use RobertGDev\Toon\Toon;
use RobertGDev\Toon\Types\EncodeOptions;

describe('primitives', function () {
    it('encodes safe strings without quotes', function () {
        expect(Toon::encode('hello'))->toBe('hello');
        expect(Toon::encode('Ada_99'))->toBe('Ada_99');
    });

    it('quotes empty string', function () {
        expect(Toon::encode(''))->toBe('""');
    });

    it('quotes strings that look like booleans or numbers', function () {
        expect(Toon::encode('true'))->toBe('"true"');
        expect(Toon::encode('false'))->toBe('"false"');
        expect(Toon::encode('null'))->toBe('"null"');
        expect(Toon::encode('42'))->toBe('"42"');
        expect(Toon::encode('-3.14'))->toBe('"-3.14"');
    });

    it('escapes control characters in strings', function () {
        expect(Toon::encode("line1\nline2"))->toBe('"line1\\nline2"');
        expect(Toon::encode("tab\there"))->toBe('"tab\\there"');
        expect(Toon::encode("return\rcarriage"))->toBe('"return\\rcarriage"');
        expect(Toon::encode('C:\\Users\\path'))->toBe('"C:\\\\Users\\\\path"');
    });

    it('quotes strings with structural characters', function () {
        expect(Toon::encode('[3]: x,y'))->toBe('"[3]: x,y"');
        expect(Toon::encode('- item'))->toBe('"- item"');
        expect(Toon::encode('[test]'))->toBe('"[test]"');
        expect(Toon::encode('{key}'))->toBe('"{key}"');
    });

    it('handles Unicode and emoji', function () {
        expect(Toon::encode('café'))->toBe('café');
        expect(Toon::encode('你好'))->toBe('你好');
        expect(Toon::encode('🚀'))->toBe('🚀');
        expect(Toon::encode('hello 👋 world'))->toBe('hello 👋 world');
    });

    it('encodes numbers', function () {
        expect(Toon::encode(42))->toBe('42');
        expect(Toon::encode(3.14))->toBe('3.14');
        expect(Toon::encode(-7))->toBe('-7');
        expect(Toon::encode(0))->toBe('0');
    });

    it('encodes booleans', function () {
        expect(Toon::encode(true))->toBe('true');
        expect(Toon::encode(false))->toBe('false');
    });

    it('encodes null', function () {
        expect(Toon::encode(null))->toBe('null');
    });
});

describe('objects (simple)', function () {
    it('preserves key order in objects', function () {
        $obj = [
            'id' => 123,
            'name' => 'Ada',
            'active' => true,
        ];
        expect(Toon::encode($obj))->toBe("id: 123\nname: Ada\nactive: true");
    });

    it('encodes null values in objects', function () {
        $obj = ['id' => 123, 'value' => null];
        expect(Toon::encode($obj))->toBe("id: 123\nvalue: null");
    });

    it('encodes empty objects as empty string', function () {
        expect(Toon::encode(new StdClass()))->toBe('');
    });

    it('quotes string values with special characters', function () {
        expect(Toon::encode(['note' => 'a:b']))->toBe('note: "a:b"');
        expect(Toon::encode(['note' => 'a,b']))->toBe('note: "a,b"');
        expect(Toon::encode(['text' => "line1\nline2"]))->toBe('text: "line1\\nline2"');
    });

    it('quotes string values with leading/trailing spaces', function () {
        expect(Toon::encode(['text' => ' padded ']))->toBe('text: " padded "');
        expect(Toon::encode(['text' => '  ']))->toBe('text: "  "');
    });

    it('quotes string values that look like booleans/numbers', function () {
        expect(Toon::encode(['v' => 'true']))->toBe('v: "true"');
        expect(Toon::encode(['v' => '42']))->toBe('v: "42"');
        expect(Toon::encode(['v' => '-7.5']))->toBe('v: "-7.5"');
    });
});

describe('objects (keys)', function () {
    it('quotes keys with special characters', function () {
        expect(Toon::encode(['order:id' => 7]))->toBe('"order:id": 7');
        expect(Toon::encode(['[index]' => 5]))->toBe('"[index]": 5');
        expect(Toon::encode(['{key}' => 5]))->toBe('"{key}": 5');
        expect(Toon::encode(['a,b' => 1]))->toBe('"a,b": 1');
    });

    it('quotes keys with spaces or leading hyphens', function () {
        expect(Toon::encode(['full name' => 'Ada']))->toBe('"full name": Ada');
        expect(Toon::encode(['-lead' => 1]))->toBe('"-lead": 1');
        expect(Toon::encode([' a ' => 1]))->toBe('" a ": 1');
    });

    it('quotes numeric keys', function () {
        expect(Toon::encode([123 => 'x']))->toBe('"123": x');
    });

    it('quotes empty string key', function () {
        expect(Toon::encode(['' => 1]))->toBe('"": 1');
    });

    it('escapes control characters in keys', function () {
        expect(Toon::encode(["line\nbreak" => 1]))->toBe('"line\\nbreak": 1');
        expect(Toon::encode(["tab\there" => 2]))->toBe('"tab\\there": 2');
    });
});

describe('nested objects', function () {
    it('encodes deeply nested objects', function () {
        $obj = [
            'a' => [
                'b' => [
                    'c' => 'deep',
                ],
            ],
        ];
        expect(Toon::encode($obj))->toBe("a:\n  b:\n    c: deep");
    });

    it('encodes empty nested object', function () {
        expect(Toon::encode(['user' => new StdClass()]))->toBe('user:');
    });

    it('encodes StdClass objects with properties', function () {
        $obj = new StdClass();
        $obj->id = 123;
        $obj->name = 'Ada';
        $obj->active = true;
        
        expect(Toon::encode($obj))->toBe("id: 123\nname: Ada\nactive: true");
    });

    it('encodes nested StdClass with properties', function () {
        $user = new StdClass();
        $user->name = 'Ada';
        
        $obj = new StdClass();
        $obj->user = $user;
        $obj->count = 5;
        
        expect(Toon::encode($obj))->toBe("user:\n  name: Ada\ncount: 5");
    });

    it('encodes nested empty StdClass objects', function () {
        $inner = new StdClass();
        
        $obj = new StdClass();
        $obj->config = $inner;
        $obj->status = 'active';
        
        expect(Toon::encode($obj))->toBe("config:\nstatus: active");
    });

    it('encodes deeply nested StdClass objects with mixed empty and non-empty', function () {
        $level3 = new StdClass();
        $level3->value = 'deep';
        
        $level2 = new StdClass();
        $level2->data = $level3;
        $level2->empty = new StdClass();
        
        $obj = new StdClass();
        $obj->nested = $level2;
        
        expect(Toon::encode($obj))->toBe("nested:\n  data:\n    value: deep\n  empty:");
    });

    it('encodes mixed array and StdClass structures', function () {
        $meta = new StdClass();
        $meta->version = '1.0';
        
        $obj = ['items' => [1, 2, 3], 'meta' => $meta];
        
        expect(Toon::encode($obj))->toBe("items[3]: 1,2,3\nmeta:\n  version: \"1.0\"");
    });
});

describe('arrays of primitives', function () {
    it('encodes string arrays inline', function () {
        $obj = ['tags' => ['reading', 'gaming']];
        expect(Toon::encode($obj))->toBe('tags[2]: reading,gaming');
    });

    it('encodes number arrays inline', function () {
        $obj = ['nums' => [1, 2, 3]];
        expect(Toon::encode($obj))->toBe('nums[3]: 1,2,3');
    });

    it('encodes mixed primitive arrays inline', function () {
        $obj = ['data' => ['x', 'y', true, 10]];
        expect(Toon::encode($obj))->toBe('data[4]: x,y,true,10');
    });

    it('encodes empty arrays', function () {
        $obj = ['items' => []];
        expect(Toon::encode($obj))->toBe('items[0]:');
    });

    it('handles empty string in arrays', function () {
        $obj = ['items' => ['']];
        expect(Toon::encode($obj))->toBe('items[1]: ""');
        
        $obj2 = ['items' => ['a', '', 'b']];
        expect(Toon::encode($obj2))->toBe('items[3]: a,"",b');
    });

    it('quotes array strings with special characters', function () {
        $obj = ['items' => ['a', 'b,c', 'd:e']];
        expect(Toon::encode($obj))->toBe('items[3]: a,"b,c","d:e"');
    });
});

describe('arrays of objects (tabular and list items)', function () {
    it('encodes arrays of similar objects in tabular format', function () {
        $obj = [
            'items' => [
                ['sku' => 'A1', 'qty' => 2, 'price' => 9.99],
                ['sku' => 'B2', 'qty' => 1, 'price' => 14.5],
            ],
        ];
        expect(Toon::encode($obj))->toBe("items[2]{sku,qty,price}:\n  A1,2,9.99\n  B2,1,14.5");
    });

    it('handles null values in tabular format', function () {
        $obj = [
            'items' => [
                ['id' => 1, 'value' => null],
                ['id' => 2, 'value' => 'test'],
            ],
        ];
        expect(Toon::encode($obj))->toBe("items[2]{id,value}:\n  1,null\n  2,test");
    });

    it('uses list format for objects with different fields', function () {
        $obj = [
            'items' => [
                ['id' => 1, 'name' => 'First'],
                ['id' => 2, 'name' => 'Second', 'extra' => true],
            ],
        ];
        expect(Toon::encode($obj))->toBe(
            "items[2]:\n"
            . "  - id: 1\n"
            . "    name: First\n"
            . "  - id: 2\n"
            . "    name: Second\n"
            . "    extra: true"
        );
    });

    it('uses list format for objects with nested values', function () {
        $obj = [
            'items' => [
                ['id' => 1, 'nested' => ['x' => 1]],
            ],
        ];
        expect(Toon::encode($obj))->toBe(
            "items[1]:\n"
            . "  - id: 1\n"
            . "    nested:\n"
            . "      x: 1"
        );
    });
});

describe('arrays of arrays (primitives only)', function () {
    it('encodes nested arrays of primitives', function () {
        $obj = [
            'pairs' => [['a', 'b'], ['c', 'd']],
        ];
        expect(Toon::encode($obj))->toBe("pairs[2]:\n  - [2]: a,b\n  - [2]: c,d");
    });

    it('handles empty inner arrays', function () {
        $obj = [
            'pairs' => [[], []],
        ];
        expect(Toon::encode($obj))->toBe("pairs[2]:\n  - [0]:\n  - [0]:");
    });

    it('handles mixed-length inner arrays', function () {
        $obj = [
            'pairs' => [[1], [2, 3]],
        ];
        expect(Toon::encode($obj))->toBe("pairs[2]:\n  - [1]: 1\n  - [2]: 2,3");
    });
});

describe('root arrays', function () {
    it('encodes arrays of primitives at root level', function () {
        $arr = ['x', 'y', 'true', true, 10];
        expect(Toon::encode($arr))->toBe('[5]: x,y,"true",true,10');
    });

    it('encodes arrays of similar objects in tabular format', function () {
        $arr = [['id' => 1], ['id' => 2]];
        expect(Toon::encode($arr))->toBe("[2]{id}:\n  1\n  2");
    });

    it('encodes arrays of different objects in list format', function () {
        $arr = [['id' => 1], ['id' => 2, 'name' => 'Ada']];
        expect(Toon::encode($arr))->toBe("[2]:\n  - id: 1\n  - id: 2\n    name: Ada");
    });

    it('encodes empty arrays at root level', function () {
        expect(Toon::encode([]))->toBe('[0]:');
    });
});

describe('delimiter options', function () {
    it('encodes primitive arrays with tab delimiter', function () {
        $obj = ['tags' => ['reading', 'gaming', 'coding']];
        $options = new EncodeOptions(delimiter: "\t");
        expect(Toon::encode($obj, $options))->toBe("tags[3\t]: reading\tgaming\tcoding");
    });

    it('encodes primitive arrays with pipe delimiter', function () {
        $obj = ['tags' => ['reading', 'gaming', 'coding']];
        $options = new EncodeOptions(delimiter: '|');
        expect(Toon::encode($obj, $options))->toBe("tags[3|]: reading|gaming|coding");
    });

    it('encodes tabular arrays with tab delimiter', function () {
        $obj = [
            'items' => [
                ['sku' => 'A1', 'qty' => 2, 'price' => 9.99],
                ['sku' => 'B2', 'qty' => 1, 'price' => 14.5],
            ],
        ];
        $options = new EncodeOptions(delimiter: "\t");
        expect(Toon::encode($obj, $options))->toBe("items[2\t]{sku\tqty\tprice}:\n  A1\t2\t9.99\n  B2\t1\t14.5");
    });
});

describe('length marker option', function () {
    it('adds length marker to primitive arrays', function () {
        $obj = ['tags' => ['reading', 'gaming', 'coding']];
        $options = new EncodeOptions(lengthMarker: '#');
        expect(Toon::encode($obj, $options))->toBe('tags[#3]: reading,gaming,coding');
    });

    it('handles empty arrays', function () {
        $options = new EncodeOptions(lengthMarker: '#');
        expect(Toon::encode(['items' => []], $options))->toBe('items[#0]:');
    });

    it('adds length marker to tabular arrays', function () {
        $obj = [
            'items' => [
                ['sku' => 'A1', 'qty' => 2, 'price' => 9.99],
                ['sku' => 'B2', 'qty' => 1, 'price' => 14.5],
            ],
        ];
        $options = new EncodeOptions(lengthMarker: '#');
        expect(Toon::encode($obj, $options))->toBe("items[#2]{sku,qty,price}:\n  A1,2,9.99\n  B2,1,14.5");
    });

    it('default is false (no length marker)', function () {
        $obj = ['tags' => ['reading', 'gaming', 'coding']];
        expect(Toon::encode($obj))->toBe('tags[3]: reading,gaming,coding');
    });
});