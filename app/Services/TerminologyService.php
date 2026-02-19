<?php

namespace App\Services;

use App\Models\TerminologyMapping;
use App\Models\TerminologyStandard;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class TerminologyService
{
    /**
     * Retrieve context-specific terminology terms grouped by system item.
     */
    public function getContextTerms(string $context, ?string $query = null, ?int $limit = null): array
    {
        $definition = config("terminology.contexts.{$context}");

        if (!$definition) {
            throw new InvalidArgumentException("Unknown terminology context: {$context}");
        }

        $standardCodes = Arr::get($definition, 'standards', []);
        $limit = $limit && $limit > 0 ? $limit : config('terminology.default_limit', 20);

        if (empty($standardCodes)) {
            return [
                'context' => $context,
                'context_label' => Arr::get($definition, 'label', ucfirst($context)),
                'standards' => [],
                'items' => [],
            ];
        }

        $standards = TerminologyStandard::whereIn('standard_code', $standardCodes)
            ->get(['id', 'standard_code', 'standard_name'])
            ->keyBy('id');

        if ($standards->isEmpty()) {
            return [
                'context' => $context,
                'context_label' => Arr::get($definition, 'label', ucfirst($context)),
                'standards' => [],
                'items' => [],
            ];
        }

        $priority = array_values($standardCodes);
        $priorityIndex = array_flip($priority);
        $standardIds = $standards->keys()->all();

        $mappings = TerminologyMapping::with(['sourceStandard', 'targetStandard', 'systemItem'])
            ->whereNotNull('system_atc_code')
            ->whereIn('mapping_status', ['active', 'pending_review'])
            ->where(function ($queryBuilder) use ($standardIds) {
                $queryBuilder->whereIn('source_standard_id', $standardIds)
                    ->orWhereIn('target_standard_id', $standardIds);
            })
            ->when($query, function ($queryBuilder) use ($query) {
                $search = "%{$query}%";
                $queryBuilder->where(function ($inner) use ($search) {
                    $inner->where('source_name', 'like', $search)
                        ->orWhere('source_code', 'like', $search)
                        ->orWhere('target_name', 'like', $search)
                        ->orWhere('target_code', 'like', $search)
                        ->orWhereHas('systemItem', function ($itemQuery) use ($search) {
                            $itemQuery->where('name', 'like', $search)
                                ->orWhere('description', 'like', $search);
                        });
                });
            })
            ->orderByDesc('updated_at')
            ->limit($limit * 4)
            ->get();

        $grouped = [];

        foreach ($mappings as $mapping) {
            $itemKey = $mapping->system_atc_code;
            $systemItem = $mapping->systemItem;

            if (!isset($grouped[$itemKey])) {
                $grouped[$itemKey] = [
                    'system_atc_code' => $mapping->system_atc_code,
                    'system_item_name' => $systemItem->name ?? null,
                    'system_item_description' => $systemItem->description ?? null,
                    'terms' => [],
                ];
            }

            foreach (['source', 'target'] as $side) {
                $standardRelation = $side === 'source' ? $mapping->sourceStandard : $mapping->targetStandard;
                if (!$standardRelation) {
                    continue;
                }

                $standardCode = $standardRelation->standard_code;
                if (!in_array($standardCode, $standardCodes, true)) {
                    continue;
                }

                $termKey = $standardCode . '|' . ($side === 'source' ? $mapping->source_code : $mapping->target_code);

                if (isset($grouped[$itemKey]['terms'][$termKey])) {
                    continue;
                }

                $grouped[$itemKey]['terms'][$termKey] = [
                    'mapping_id' => $mapping->id,
                    'standard_code' => $standardCode,
                    'standard_name' => $standardRelation->standard_name,
                    'code' => $side === 'source' ? $mapping->source_code : $mapping->target_code,
                    'name' => $side === 'source' ? $mapping->source_name : $mapping->target_name,
                    'mapping_type' => $mapping->mapping_type,
                    'confidence_level' => $mapping->confidence_level,
                    'mapping_status' => $mapping->mapping_status,
                    'role' => $side,
                ];
            }
        }

        $items = collect($grouped)
            ->map(function (array $item) use ($priorityIndex) {
                $terms = collect($item['terms'])->values();

                $sorted = $terms->sort(function ($a, $b) use ($priorityIndex) {
                    return ($priorityIndex[$a['standard_code']] ?? PHP_INT_MAX)
                        <=> ($priorityIndex[$b['standard_code']] ?? PHP_INT_MAX);
                })->values();

                $item['terms'] = $sorted;
                $item['preferred_term'] = $sorted->first();

                return $item;
            })
            ->filter(function (array $item) {
                return !empty($item['terms']);
            })
            ->values()
            ->take($limit)
            ->all();

        return [
            'context' => $context,
            'context_label' => Arr::get($definition, 'label', ucfirst($context)),
            'standards' => $standards->values()->map(function ($standard) {
                return [
                    'id' => $standard->id,
                    'code' => $standard->standard_code,
                    'name' => $standard->standard_name,
                ];
            })->all(),
            'items' => $items,
        ];
    }
}
