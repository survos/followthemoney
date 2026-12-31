<?php

declare(strict_types=1);

namespace Survos\FollowTheMoney;

/** A schema projection for OWL viewers. FtM validation remains the model's responsibility. */
final class TurtleExporter
{
    public function export(Model $model): string
    {
        $lines = [
            '@prefix owl: <http://www.w3.org/2002/07/owl#> .',
            '@prefix rdfs: <http://www.w3.org/2000/01/rdf-schema#> .',
            '@prefix ftm: <https://survos.com/ns/ftm#> .',
            '',
            'ftm:type a owl:AnnotationProperty .',
        ];
        foreach ($model->schemas() as $schema) {
            $class = self::iri($schema->name);
            $lines[] = '';
            $lines[] = $class.' a owl:Class ; rdfs:label '.self::literal($schema->name).' .';
            if (isset($schema->definition['description'])) {
                $lines[] = $class.' rdfs:comment '.self::literal($schema->definition['description']).' .';
            }
            foreach ($schema->definition['extends'] ?? [] as $parent) {
                $lines[] = $class.' rdfs:subClassOf '.self::iri($model->schema($parent)->name).' .';
            }
            foreach ($schema->declaredProperties() as $property) {
                $entity = 'entity' === $property->type;
                $kind = $entity ? 'owl:ObjectProperty' : 'owl:DatatypeProperty';
                $iri = self::iri($schema->name, $property->name);
                $line = $iri.' a '.$kind.' ; rdfs:label '.self::literal($property->name)
                    .' ; rdfs:domain '.$class.' ; ftm:type '.self::literal($property->type);
                if ($entity) {
                    $line .= ' ; rdfs:range '.self::iri($model->schema($property->range ?? 'Thing')->name);
                }
                $lines[] = $line.' .';
            }
        }

        return implode("\n", $lines)."\n";
    }

    private static function iri(string $schema, ?string $property = null): string
    {
        $path = 'https://survos.com/ns/ftm/'.rawurlencode($schema);

        return '<'.$path.(null === $property ? '' : '#'.rawurlencode($property)).'>';
    }

    private static function literal(string $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
