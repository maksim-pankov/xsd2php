<?php

namespace GoetasWebservices\Xsd\XsdToPhp\Tests\PHP;

use Doctrine\Instantiator\Instantiator;
use GoetasWebservices\Xsd\XsdToPhp\Php\ClassGenerator;
use GoetasWebservices\Xsd\XsdToPhp\Php\Structure\PHPArg;
use GoetasWebservices\Xsd\XsdToPhp\Php\Structure\PHPClass;
use GoetasWebservices\Xsd\XsdToPhp\Php\Structure\PHPClassOf;
use GoetasWebservices\Xsd\XsdToPhp\Php\Structure\PHPProperty;
use PHPUnit\Framework\TestCase;

class ClassGeneratorDefaultInitializationTest extends TestCase
{
    public function testDefaultsAreAppliedOnlyWhenConstructorRuns(): void
    {
        $parent = new PHPClass('BaseWithDefaults', 'GeneratedDefaults');
        $parent->addProperty((new PHPProperty('version', new PHPClass('string')))->setFixed('base'));
        $parent->addProperty((new PHPProperty('enabled', new PHPClass('bool')))->setFixed('false'));

        $child = new PHPClass('ChildWithDefaults', 'GeneratedDefaults');
        $child->setExtends($parent);
        $child->addProperty((new PHPProperty('version', new PHPClass('string')))->setFixed('child'));
        $child->addProperty((new PHPProperty('empty', new PHPClass('string')))->setDefault(''));

        $items = new PHPArg('items', new PHPClass('string'));
        $items->setDefault([]);
        $child->addProperty(new PHPProperty('items', new PHPClassOf($items)));

        $generator = new ClassGenerator();
        eval($generator->generate($parent)->generate());
        eval($generator->generate($child)->generate());

        $className = 'GeneratedDefaults\\ChildWithDefaults';
        $new = new $className();
        self::assertSame('child', $new->getVersion());
        self::assertFalse($new->getEnabled());
        self::assertSame('', $new->getEmpty());
        self::assertSame([], $new->getItems());

        $deserialized = (new Instantiator())->instantiate($className);
        self::assertNull($deserialized->getVersion());
        self::assertNull($deserialized->getEnabled());
        self::assertNull($deserialized->getEmpty());
        self::assertNull($deserialized->getItems());
    }

    public function testExistingValueConstructorRetainsItsArgumentAndInitializesDefaults(): void
    {
        $simple = new PHPClass('SimpleValue', 'GeneratedDefaults');
        $simple->addProperty(new PHPProperty('__value', new PHPClass('string')));

        $type = new PHPClass('ValueWithDefaults', 'GeneratedDefaults');
        $type->setExtends($simple);
        $type->addProperty((new PHPProperty('code', new PHPClass('string')))->setFixed('fixed'));

        $child = new PHPClass('NestedValueWithDefaults', 'GeneratedDefaults');
        $child->setExtends($type);
        $child->addProperty((new PHPProperty('status', new PHPClass('string')))->setFixed('ready'));

        $generator = new ClassGenerator();
        eval($generator->generate($type)->generate());
        eval($generator->generate($child)->generate());

        $className = 'GeneratedDefaults\\ValueWithDefaults';
        $new = new $className('content');
        self::assertSame('content', $new->value());
        self::assertSame('fixed', $new->getCode());

        $deserialized = (new Instantiator())->instantiate($className);
        self::assertNull($deserialized->getCode());

        $childClassName = 'GeneratedDefaults\\NestedValueWithDefaults';
        $nested = new $childClassName('nested content');
        self::assertSame('nested content', $nested->value());
        self::assertSame('fixed', $nested->getCode());
        self::assertSame('ready', $nested->getStatus());

        $nestedDeserialized = (new Instantiator())->instantiate($childClassName);
        self::assertNull($nestedDeserialized->getCode());
        self::assertNull($nestedDeserialized->getStatus());
    }
}
