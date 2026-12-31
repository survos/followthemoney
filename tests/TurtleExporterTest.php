<?php

declare(strict_types=1);

namespace Survos\FollowTheMoney\Tests;

use PHPUnit\Framework\TestCase;
use Survos\FollowTheMoney\Model;
use Survos\FollowTheMoney\TurtleExporter;

final class TurtleExporterTest extends TestCase
{
    public function testBundledSchema(): void
    {
        $ttl = (new TurtleExporter())->export(Model::bundled());
        self::assertSame(70, substr_count($ttl, ' a owl:Class '));
        self::assertSame(81, substr_count($ttl, ' rdfs:subClassOf '));
        self::assertSame(91, substr_count($ttl, ' a owl:ObjectProperty '));
        self::assertSame(411, substr_count($ttl, ' a owl:DatatypeProperty '));
        self::assertStringContainsString('Family#relative> a owl:ObjectProperty ; rdfs:label "relative" ; rdfs:domain <https://survos.com/ns/ftm/Family> ; ftm:type "entity" ; rdfs:range <https://survos.com/ns/ftm/Person>', $ttl);
        self::assertStringNotContainsString('Person#familyPerson>', $ttl);
    }

    public function testLocalPropertiesAndEscaping(): void
    {
        $model = Model::bundled()->withSchemas([
            'Local' => ['description' => "A \"quote\"\nB", 'properties' => ['a/b' => ['type' => 'text']]],
            'Child' => ['extends' => ['Local']],
        ]);
        $ttl = (new TurtleExporter())->export($model);
        self::assertStringContainsString('rdfs:comment "A \"quote\"\nB"', $ttl);
        self::assertStringContainsString('Local#a%2Fb> a owl:DatatypeProperty', $ttl);
        self::assertStringNotContainsString('Child#a%2Fb>', $ttl);
    }
}
