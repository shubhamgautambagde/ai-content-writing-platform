<?php
declare(strict_types=1);

namespace App\Services\Provider;

/**
 * Offline template assistant. Produces structured outlines/drafts from the brief's own fields.
 * This is NOT an AI model: output is labeled as local template content and must be edited before publish.
 * It keeps the product usable when no provider key is configured.
 */
class LocalTemplateProvider
{
    public function outline(array $brief, ?array $voice): string
    {
        $audience = $brief['audience'] ?: 'the target reader';
        $tone = $brief['tone'] ?: 'professional';
        $format = $brief['format'] ?: 'blog_post';
        $keywords = $brief['target_keywords'] ? json_decode((string)$brief['target_keywords'], true) : [];
        $points = array_filter(array_map('trim', preg_split('/\r?\n/', (string)($brief['key_points'] ?? '')) ?: []));
        $cta = $brief['call_to_action'] ?: 'Book a demo / request more information';

        $formatNames = [
            'blog_post' => 'blog post', 'landing_page' => 'landing page', 'email' => 'email sequence',
            'social_post' => 'social post', 'case_study' => 'case study', 'whitepaper' => 'whitepaper',
        ];
        $label = $formatNames[$format] ?? 'content piece';

        $lines = [];
        $lines[] = '> **Local template outline** — generated from your brief without an external AI provider. '
            . 'Treat headings and notes as a skeleton: rewrite every section in your own voice before publishing.';
        $lines[] = '';
        $lines[] = '# ' . ($brief['title'] ?: 'Untitled ' . $label);
        $lines[] = '';
        $lines[] = '**Audience:** ' . e_plain($audience) . '  ';
        $lines[] = '**Tone:** ' . e_plain($tone) . '  ';
        $lines[] = '**Format:** ' . e_plain($label);
        if (!empty($keywords)) {
            $lines[] = '**Target keywords:** ' . implode(', ', array_map('e_plain', $keywords));
        }
        $lines[] = '';
        $lines[] = '## 1. Hook / opening';
        $lines[] = '- State the reader\'s main problem or desired outcome.';
        $lines[] = '- Suggested angle for a ' . e_plain($tone) . ' tone: [insert opening sentence].';
        $lines[] = '';
        $lines[] = '## 2. Context and credibility';
        $lines[] = '- Brief background the audience needs before the core message.';
        $lines[] = '- Cite one source or data point from the brief sources (verify before publishing).';
        $lines[] = '';
        $lines[] = '## 3. Core message';
        $lines[] = '- Explain the value proposition in 2–3 short paragraphs.';
        foreach (array_slice($points, 0, 5) as $i => $point) {
            $lines[] = '- Key point ' . ($i + 1) . ': ' . e_plain($point);
        }
        if (empty($points)) {
            $lines[] = '- Add 2–3 key points from the brief into this section.';
        }
        $lines[] = '';
        $lines[] = '## 4. Supporting detail / proof';
        $lines[] = '- Examples, features, FAQ, or a mini case study suited to the format.';
        $lines[] = '';
        $lines[] = '## 5. Objection handling';
        $lines[] = '- Anticipate two likely reader objections and answer each briefly.';
        $lines[] = '';
        $lines[] = '## 6. Call to action';
        $lines[] = '- Primary CTA: ' . e_plain($cta) . '.';
        $lines[] = '- Secondary CTA (optional): download / follow / reply.';
        $lines[] = '';
        $lines[] = '## Before review checklist';
        $lines[] = '- [ ] All factual claims verified against sources';
        $lines[] = '- [ ] Brand voice rules applied' . ($voice ? ': ' . e_plain($voice['name']) : '');
        $lines[] = '- [ ] Target word count: ' . ($brief['target_word_count'] ?: 'not set');
        $lines[] = '- [ ] No placeholder brackets remain';

        return implode("\n", $lines);
    }

    public function draft(array $brief, array $document, ?array $voice): string
    {
        $outline = trim((string)($document['body_md'] ?? ''));
        $audience = $brief['audience'] ?: 'the target reader';
        $voiceRules = $voice['tone_rules'] ?? '';
        $doSay = $voice['do_say'] ?? '';
        $dontSay = $voice['dont_say'] ?? '';

        $lines = [];
        $lines[] = '> **Local template draft** — offline skeleton assembled from the brief and brand voice. '
            . 'It is not AI-generated marketing copy; replace bracketed placeholders and verify facts before review.';
        $lines[] = '';
        $lines[] = '# ' . ($document['title'] ?: $brief['title'] ?: 'Working draft');
        $lines[] = '';
        $lines[] = '## Introduction';
        $lines[] = 'Write 2–3 sentences that speak directly to ' . e_plain($audience) . '. Open with the outcome they want, '
            . 'then transition into the main point. [Insert a concrete, specific opening example.]';
        $lines[] = '';
        $lines[] = '## Main body';
        if ($outline !== '') {
            $lines[] = 'Follow the approved outline structure below; expand each heading into a paragraph:';
            $lines[] = '';
            $lines[] = $outline;
        } else {
            $points = array_filter(array_map('trim', preg_split('/\r?\n/', (string)($brief['key_points'] ?? '')) ?: []));
            foreach (array_slice($points, 0, 4) as $i => $point) {
                $lines[] = '### Section ' . ($i + 1);
                $lines[] = e_plain($point) . '. Develop this in 3–5 sentences: what it means, why it matters, '
                    . 'and one practical example. [Insert example.]';
                $lines[] = '';
            }
        }
        $lines[] = '## Brand voice guidance';
        if ($voiceRules) {
            $lines[] = '- Tone rules: ' . e_plain($voiceRules);
        }
        if ($doSay) {
            $lines[] = '- Prefer: ' . e_plain($doSay);
        }
        if ($dontSay) {
            $lines[] = '- Avoid: ' . e_plain($dontSay);
        }
        if (!$voiceRules && !$doSay && !$dontSay) {
            $lines[] = '- No brand voice profile attached; keep wording neutral and factual.';
        }
        $lines[] = '';
        $lines[] = '## Call to action';
        $lines[] = 'Close with: ' . e_plain($brief['call_to_action'] ?: 'Tell the reader the single next step to take.');
        $lines[] = '';
        $lines[] = '_Draft status: local template — requires human editing and factual review before approval._';

        return implode("\n", $lines);
    }
}
