<?php

namespace Modules\ContractForge\Services;

use Modules\ContractForge\Contracts\ContractableEntity;

class TokenResolver
{
    /**
     * Resolve all tokens in a given text/template for the entity.
     */
    public static function resolve(string $text, object $entity, array $extraTokens = []): string
    {
        $subject = ContractSubjectResolver::resolve($entity);

        $tokens = $subject
            ? $subject->getContractTokens()
            : (method_exists($entity, 'getContractTokens') ? $entity->getContractTokens() : []);

        if (!empty($extraTokens)) {
            $tokens = array_merge($tokens, $extraTokens);
        }

        $entityType = $subject
            ? $subject->getContractEntityType()
            : (method_exists($entity, 'getContractEntityType') ? $entity->getContractEntityType() : null);

        $isTechnician = $entityType === 'field_service_technician';
        $blankPlaceholder = '......................';

        foreach ($tokens as $key => $value) {
            $replacement = (string) ($value ?? '');
            if ($isTechnician && $replacement === '' && $key !== 'technician_skills_table') {
                $replacement = $blankPlaceholder;
            }

            // Token values are user-controlled data (names, e-mails, phones).
            // They are injected into HTML that is later printed unescaped, so
            // escape everything except known HTML fragments (tables).
            if (! self::isHtmlToken((string) $key)) {
                $replacement = e($replacement);
            }

            $text = str_replace('{' . $key . '}', $replacement, $text);
        }

        if ($isTechnician) {
            $text = preg_replace('/\{[a-zA-Z0-9_]+\}/', $blankPlaceholder, $text) ?? $text;
        }

        return $text;
    }

    /**
     * Tokens whose value is a trusted HTML fragment (rendered tables) and must
     * therefore NOT be escaped.
     */
    protected static function isHtmlToken(string $key): bool
    {
        return $key === 'technician_skills_table' || str_ends_with($key, '_table');
    }

    /**
     * Resolve tokens in blocks list (block-based builder).
     */
    public static function resolveBlocks(array $blocks, object $entity, array $extraTokens = []): array
    {
        foreach ($blocks as &$block) {
            if (isset($block['type']) && in_array($block['type'], ['text', 'footer']) && isset($block['content'])) {
                $block['content'] = self::resolve($block['content'], $entity, $extraTokens);
            }
            if (isset($block['type']) && in_array($block['type'], ['header', 'heading']) && isset($block['title'])) {
                $block['title'] = self::resolve($block['title'], $entity, $extraTokens);
            }
            if (isset($block['type']) && $block['type'] === 'header' && isset($block['subtitle'])) {
                $block['subtitle'] = self::resolve($block['subtitle'], $entity, $extraTokens);
            }
        }
        return $blocks;
    }
}
