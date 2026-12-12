<?php
/**
 * Print document CSS — modern compact B/W themes.
 * Designs: 1 Clean · 2 Minimal · 3 Soft Card · 4 Split · 5 Contrast
 *
 * @param string $prefix quo|so
 * @param int $design 1..5
 */
function printDocStyles($prefix = 'quo', $design = 1)
{
    $prefix = preg_replace('/[^a-z]/', '', strtolower((string) $prefix)) ?: 'quo';
    $design = (int) $design;
    if ($design < 1 || $design > 5) {
        $design = 1;
    }
    $p = '.' . $prefix;

    $common = <<<CSS
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
    font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
    font-size: 11px; color: #1a1a1a; line-height: 1.4; background: #fff;
    -webkit-font-smoothing: antialiased;
}
@media print {
    body { margin: 0; }
    .no-print { display: none !important; }
    @page { margin: 8mm 10mm; }
}
.print-actions { text-align: center; padding: 10px 8px; background: #f4f4f5; border-bottom: 1px solid #e4e4e7; }
.print-actions button, .print-actions a.design-btn {
    display: inline-block; padding: 7px 14px; font-size: 12px; font-weight: 600; cursor: pointer;
    border: 1px solid #d4d4d8; border-radius: 6px; margin: 2px 3px; background: #fff; color: #18181b;
    text-decoration: none; font-family: inherit;
}
.print-actions .btn-print { background: #18181b; color: #fff; border-color: #18181b; }
.print-actions .design-btn.is-active { background: #18181b; color: #fff; border-color: #18181b; }
.print-design-label { display: block; font-size: 11px; color: #71717a; margin-bottom: 6px; letter-spacing: 0.02em; }
{$p}-print { max-width: 820px; margin: 0 auto; padding: 12px 16px 16px; }
{$p}-header-right img { max-height: 52px; max-width: 130px; object-fit: contain; }
{$p}-letterhead { text-align: center; margin-bottom: 8px; }
{$p}-letterhead img { max-width: 100%; max-height: 72px; object-fit: contain; }
{$p}-print.has-letterhead {
    max-width: none;
    width: 794px;
    min-height: 1123px;
    margin: 0 auto;
    background-size: 100% 100%;
    background-repeat: no-repeat;
    background-position: top center;
    padding: 190px 50px 100px;
}
{$p}-print.has-letterhead {$p}-title-bar { margin-top: 0; }
{$p}-print.has-letterhead {$p}-meta-row { gap: 6px; }
{$p}-print.has-letterhead {$p}-meta-box { font-size: 10px; padding: 5px 7px; }
{$p}-print.has-letterhead {$p}-info-box, {$p}-print.has-letterhead {$p}-addr-box {
    padding: 6px 8px; border-color: #d4d4d8;
}
{$p}-print.has-letterhead {$p}-items-table th { padding: 5px 6px; font-size: 8px; }
{$p}-print.has-letterhead {$p}-items-table td { padding: 5px 6px; font-size: 10px; }
{$p}-print.has-letterhead {$p}-footer { margin-top: 10px; }
{$p}-lh { margin-bottom: 10px; }
{$p}-lh-accent {
    height: 4px;
    background: linear-gradient(90deg, #18181b 0%, #18181b 60%, #e08a0a 60%, #e08a0a 100%);
}
{$p}-lh-body {
    display: flex; justify-content: space-between; align-items: center;
    padding: 12px 0 10px; gap: 16px;
}
{$p}-lh-left { flex: 1; }
{$p}-lh-company {
    font-size: 22px; font-weight: 800; color: #09090b;
    letter-spacing: -0.03em; margin-bottom: 4px; line-height: 1.2;
}
{$p}-lh-details {
    display: flex; flex-direction: column; gap: 1px;
    font-size: 9.5px; color: #52525b; line-height: 1.5;
}
{$p}-lh-details strong { font-weight: 600; color: #3f3f46; }
{$p}-lh-logo img {
    max-height: 56px; max-width: 140px; object-fit: contain;
}
{$p}-lh-line {
    height: 2px;
    background: linear-gradient(90deg, #18181b, #a1a1aa 50%, transparent 100%);
    opacity: 0.3;
}
@media print {
    {$p}-lh-accent, {$p}-lh-line {
        -webkit-print-color-adjust: exact; print-color-adjust: exact;
    }
    {$p}-print.has-letterhead {
        -webkit-print-color-adjust: exact; print-color-adjust: exact;
        width: 100%; padding-left: 40px; padding-right: 40px;
        background-size: 100% 100%;
    }
}
{$p}-items-table .text-right { text-align: right; font-variant-numeric: tabular-nums; }
{$p}-items-table .text-center { text-align: center; }
{$p}-section-body p { margin: 0 0 3px; }
{$p}-section-body ul, {$p}-section-body ol { margin: 0 0 3px 16px; }
{$p}-section-body table { border-collapse: collapse; width: 100%; }
{$p}-section-body td, {$p}-section-body th { border: 1px solid #e4e4e7; padding: 3px 5px; }
CSS;

    if ($design === 1) {
        // Clean — modern invoice: accent bar, soft chips, open table
        return $common . <<<CSS
{$p}-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px;
    padding-bottom: 8px; margin-bottom: 8px; border-bottom: 1px solid #e4e4e7; }
{$p}-company-name { font-size: 20px; font-weight: 700; letter-spacing: -0.02em; color: #09090b; margin-bottom: 2px; }
{$p}-company-info { font-size: 10px; color: #52525b; line-height: 1.45; }
{$p}-title-bar { text-align: left; font-size: 11px; font-weight: 700; letter-spacing: 0.14em; text-transform: uppercase;
    color: #09090b; margin: 0 0 8px; padding: 0 0 0 10px; border-left: 3px solid #18181b; }
{$p}-meta-row { display: flex; gap: 8px; margin-bottom: 8px; }
{$p}-meta-box { flex: 1; border: 0; padding: 6px 8px; text-align: left; background: #f4f4f5; border-radius: 6px; }
{$p}-meta-label { font-size: 8px; text-transform: uppercase; font-weight: 600; letter-spacing: 0.06em; color: #71717a; }
{$p}-meta-value { font-size: 12px; font-weight: 700; margin-top: 2px; color: #09090b; }
{$p}-meta-box.is-total { background: #18181b; }
{$p}-meta-box.is-total .{$prefix}-meta-label { color: #a1a1aa; }
{$p}-meta-box.is-total .{$prefix}-meta-value { color: #fff; }
{$p}-info-row, {$p}-addr-row { display: flex; gap: 8px; margin-bottom: 8px; }
{$p}-info-box, {$p}-addr-box { flex: 1; border: 1px solid #e4e4e7; padding: 8px 10px; border-radius: 6px; background: #fff; }
{$p}-info-box-title, {$p}-addr-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
    color: #71717a; border: 0; padding: 0; margin-bottom: 4px; }
{$p}-info-line { font-size: 11px; margin-bottom: 2px; color: #27272a; }
{$p}-info-line strong { font-weight: 600; min-width: 68px; display: inline-block; color: #52525b; }
{$p}-addr-text { font-size: 11px; white-space: pre-line; color: #27272a; line-height: 1.45; }
{$p}-items-table { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 6px;
    border: 1px solid #e4e4e7; border-radius: 6px; overflow: hidden; }
{$p}-items-table th { background: #f4f4f5; font-size: 9px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.04em; color: #52525b; padding: 7px 8px; border-bottom: 1px solid #e4e4e7; text-align: left; }
{$p}-items-table td { padding: 6px 8px; border-bottom: 1px solid #f4f4f5; font-size: 11px; color: #27272a; }
{$p}-items-table tbody tr:last-child td { border-bottom: 0; }
{$p}-totals { width: 260px; margin: 4px 0 10px auto; border: 0; }
{$p}-totals table { width: 100%; border-collapse: collapse; }
{$p}-totals td { padding: 4px 0; font-size: 11px; border: 0; }
{$p}-totals .lbl { text-align: right; font-weight: 500; color: #52525b; padding-right: 14px; }
{$p}-totals .val { text-align: right; font-weight: 600; width: 100px; color: #18181b; }
{$p}-totals .grand .lbl, {$p}-totals .grand .val { border-top: 1px solid #18181b; font-weight: 700;
    font-size: 12px; padding-top: 6px; color: #09090b; }
{$p}-section { margin-bottom: 8px; }
{$p}-section-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
    color: #71717a; border: 0; display: block; margin-bottom: 3px; }
{$p}-section-body { font-size: 11px; color: #3f3f46; }
{$p}-footer { margin-top: 14px; display: flex; justify-content: space-between; align-items: flex-end;
    border-top: 1px solid #e4e4e7; padding-top: 8px; }
{$p}-footer-left { font-size: 9px; color: #71717a; }
{$p}-sign-box { text-align: center; min-width: 150px; }
{$p}-sign-line { border-top: 1px solid #18181b; margin-top: 32px; padding-top: 4px; font-size: 9px;
    font-weight: 600; color: #52525b; }
CSS;
    }

    if ($design === 2) {
        // Minimal — airy lines, no fills, modern typography
        return $common . <<<CSS
{$p}-print { padding: 10px 14px; }
{$p}-header { display: flex; justify-content: space-between; gap: 12px; padding-bottom: 6px; margin-bottom: 6px; }
{$p}-company-name { font-size: 18px; font-weight: 600; letter-spacing: -0.03em; }
{$p}-company-info { font-size: 10px; color: #71717a; line-height: 1.4; }
{$p}-title-bar { text-align: left; font-size: 10px; font-weight: 600; letter-spacing: 0.18em; text-transform: uppercase;
    color: #a1a1aa; margin: 0 0 6px; padding: 0; border: 0; }
{$p}-meta-row { display: flex; gap: 0; margin-bottom: 8px; padding: 6px 0; border-top: 1px solid #e4e4e7; border-bottom: 1px solid #e4e4e7; }
{$p}-meta-box { flex: 1; border: 0; padding: 0 8px; text-align: left; background: transparent; }
{$p}-meta-box + {$p}-meta-box { border-left: 1px solid #e4e4e7; }
{$p}-meta-label { font-size: 8px; text-transform: uppercase; letter-spacing: 0.08em; color: #a1a1aa; font-weight: 600; }
{$p}-meta-value { font-size: 12px; font-weight: 700; margin-top: 1px; }
{$p}-meta-box.is-total .{$prefix}-meta-value { font-size: 13px; }
{$p}-info-row, {$p}-addr-row { display: flex; gap: 16px; margin-bottom: 8px; }
{$p}-info-box, {$p}-addr-box { flex: 1; border: 0; padding: 0; }
{$p}-info-box-title, {$p}-addr-title { font-size: 8px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.1em; color: #a1a1aa; margin-bottom: 3px; border: 0; padding: 0; }
{$p}-info-line { font-size: 11px; margin: 0 0 1px; }
{$p}-info-line strong { min-width: 62px; display: inline-block; font-weight: 500; color: #71717a; }
{$p}-addr-text { font-size: 11px; white-space: pre-line; color: #3f3f46; }
{$p}-items-table { width: 100%; border-collapse: collapse; margin-bottom: 4px; border: 0; }
{$p}-items-table th { background: transparent; font-size: 8px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.08em; color: #71717a; padding: 5px 4px; border-bottom: 1px solid #18181b; text-align: left; }
{$p}-items-table td { padding: 5px 4px; border-bottom: 1px solid #f4f4f5; font-size: 11px; }
{$p}-totals { width: 240px; margin: 6px 0 8px auto; border: 0; }
{$p}-totals table { width: 100%; border-collapse: collapse; }
{$p}-totals td { padding: 3px 0; font-size: 11px; border: 0; }
{$p}-totals .lbl { text-align: right; padding-right: 12px; color: #71717a; font-weight: 500; }
{$p}-totals .val { text-align: right; font-weight: 600; width: 90px; }
{$p}-totals .grand .lbl, {$p}-totals .grand .val { border-top: 1.5px solid #18181b; font-weight: 700; padding-top: 5px; color: #09090b; }
{$p}-section { margin-bottom: 6px; }
{$p}-section-title { font-size: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em;
    color: #a1a1aa; border: 0; margin-bottom: 2px; display: block; }
{$p}-section-body { font-size: 10px; color: #52525b; }
{$p}-footer { margin-top: 12px; display: flex; justify-content: space-between; border-top: 1px solid #e4e4e7; padding-top: 6px; }
{$p}-footer-left { font-size: 8px; color: #a1a1aa; }
{$p}-sign-box { text-align: center; min-width: 140px; }
{$p}-sign-line { border-top: 1px solid #18181b; margin-top: 28px; padding-top: 3px; font-size: 8px; font-weight: 600; color: #71717a; }
CSS;
    }

    if ($design === 3) {
        // Soft Card — stacked soft panels, modern SaaS invoice feel
        return $common . <<<CSS
{$p}-print { padding: 10px 12px; background: #fafafa; }
{$p}-header { display: flex; justify-content: space-between; gap: 10px; padding: 10px 12px; margin-bottom: 6px;
    background: #fff; border: 1px solid #e4e4e7; border-radius: 8px; }
{$p}-company-name { font-size: 18px; font-weight: 700; letter-spacing: -0.02em; }
{$p}-company-info { font-size: 10px; color: #71717a; line-height: 1.4; }
{$p}-title-bar { text-align: center; font-size: 11px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase;
    margin: 0 0 6px; padding: 8px; background: #18181b; color: #fff; border-radius: 8px; border: 0; }
{$p}-meta-row { display: flex; gap: 6px; margin-bottom: 6px; }
{$p}-meta-box { flex: 1; border: 1px solid #e4e4e7; padding: 7px 8px; text-align: center; background: #fff; border-radius: 8px; }
{$p}-meta-label { font-size: 8px; text-transform: uppercase; letter-spacing: 0.06em; font-weight: 600; color: #71717a; }
{$p}-meta-value { font-size: 12px; font-weight: 700; margin-top: 2px; }
{$p}-meta-box.is-total { border-color: #18181b; background: #f4f4f5; }
{$p}-info-row, {$p}-addr-row { display: flex; gap: 6px; margin-bottom: 6px; }
{$p}-info-box, {$p}-addr-box { flex: 1; border: 1px solid #e4e4e7; padding: 8px 10px; background: #fff; border-radius: 8px; }
{$p}-info-box-title, {$p}-addr-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
    color: #71717a; margin-bottom: 4px; border: 0; padding: 0; }
{$p}-info-line { font-size: 11px; margin: 0 0 1px; }
{$p}-info-line strong { min-width: 64px; display: inline-block; font-weight: 600; color: #52525b; }
{$p}-addr-text { font-size: 11px; white-space: pre-line; }
{$p}-items-table { width: 100%; border-collapse: separate; border-spacing: 0; margin-bottom: 6px;
    background: #fff; border: 1px solid #e4e4e7; border-radius: 8px; overflow: hidden; }
{$p}-items-table th { background: #f4f4f5; font-size: 9px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.04em; color: #52525b; padding: 7px 8px; border-bottom: 1px solid #e4e4e7; text-align: left; }
{$p}-items-table td { padding: 6px 8px; border-bottom: 1px solid #f4f4f5; font-size: 11px; }
{$p}-items-table tbody tr:last-child td { border-bottom: 0; }
{$p}-totals { width: 260px; margin: 0 0 8px auto; border: 1px solid #e4e4e7; border-radius: 8px;
    background: #fff; padding: 6px 10px; }
{$p}-totals table { width: 100%; border-collapse: collapse; }
{$p}-totals td { padding: 3px 0; font-size: 11px; border: 0; }
{$p}-totals .lbl { text-align: right; font-weight: 500; color: #52525b; padding-right: 12px; }
{$p}-totals .val { text-align: right; font-weight: 600; width: 95px; }
{$p}-totals .grand .lbl, {$p}-totals .grand .val { border-top: 1px solid #e4e4e7; font-weight: 700; padding-top: 5px; }
{$p}-section { margin-bottom: 6px; padding: 8px 10px; background: #fff; border: 1px solid #e4e4e7; border-radius: 8px; }
{$p}-section-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;
    color: #71717a; border: 0; margin-bottom: 3px; display: block; }
{$p}-section-body { font-size: 10px; color: #3f3f46; }
{$p}-footer { margin-top: 8px; display: flex; justify-content: space-between; padding: 8px 10px;
    background: #fff; border: 1px solid #e4e4e7; border-radius: 8px; }
{$p}-footer-left { font-size: 9px; color: #71717a; }
{$p}-sign-box { text-align: center; min-width: 140px; }
{$p}-sign-line { border-top: 1px solid #18181b; margin-top: 26px; padding-top: 3px; font-size: 9px; font-weight: 600; }
CSS;
    }

    if ($design === 4) {
        // Split — bold doc title + inline meta row, modern ledger
        return $common . <<<CSS
{$p}-print { padding: 8px 12px; }
{$p}-header { display: flex; justify-content: space-between; align-items: flex-end; gap: 10px;
    margin-bottom: 4px; padding-bottom: 0; border: 0; }
{$p}-company-name { font-size: 16px; font-weight: 700; letter-spacing: -0.02em; }
{$p}-company-info { font-size: 9px; color: #71717a; line-height: 1.35; }
{$p}-title-bar { display: flex; align-items: baseline; justify-content: space-between; gap: 8px;
    text-align: left; font-size: 22px; font-weight: 800; letter-spacing: -0.04em; text-transform: none;
    margin: 0 0 8px; padding: 4px 0 8px; border: 0; border-bottom: 2px solid #18181b; color: #09090b; }
{$p}-meta-row { display: flex; gap: 12px; margin-bottom: 8px; flex-wrap: wrap; }
{$p}-meta-box { flex: 0 1 auto; min-width: 110px; border: 0; padding: 0; text-align: left; background: transparent; }
{$p}-meta-label { display: inline; font-size: 10px; font-weight: 500; text-transform: none; color: #71717a; margin-right: 4px; }
{$p}-meta-label::after { content: ''; }
{$p}-meta-value { display: inline; font-size: 12px; font-weight: 700; }
{$p}-meta-box.is-total .{$prefix}-meta-value { font-size: 13px; }
{$p}-info-row { display: flex; gap: 20px; margin-bottom: 6px; }
{$p}-addr-row { display: flex; gap: 20px; margin-bottom: 8px; }
{$p}-info-box, {$p}-addr-box { flex: 1; border: 0; padding: 0; }
{$p}-info-box-title, {$p}-addr-title { font-size: 9px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.08em; color: #a1a1aa; margin-bottom: 2px; border: 0; padding: 0; }
{$p}-info-line { font-size: 11px; margin: 0; line-height: 1.35; }
{$p}-info-line strong { min-width: 58px; display: inline-block; font-weight: 500; color: #71717a; font-size: 10px; }
{$p}-addr-text { font-size: 11px; white-space: pre-line; line-height: 1.4; color: #3f3f46; }
{$p}-items-table { width: 100%; border-collapse: collapse; margin: 2px 0 4px; border: 0; }
{$p}-items-table th { background: #18181b; color: #fff; font-size: 9px; font-weight: 600; text-transform: uppercase;
    letter-spacing: 0.04em; padding: 6px 7px; border: 0; text-align: left; }
{$p}-items-table td { padding: 5px 7px; border-bottom: 1px solid #e4e4e7; font-size: 11px; }
{$p}-items-table tbody tr:nth-child(even) { background: #fafafa; }
{$p}-totals { width: 240px; margin: 4px 0 8px auto; border: 0; }
{$p}-totals table { width: 100%; border-collapse: collapse; }
{$p}-totals td { padding: 2px 0; font-size: 11px; border: 0; }
{$p}-totals .lbl { text-align: right; padding-right: 12px; color: #71717a; }
{$p}-totals .val { text-align: right; font-weight: 600; width: 90px; }
{$p}-totals .grand .lbl, {$p}-totals .grand .val { background: #18181b; color: #fff; font-weight: 700;
    padding: 6px 8px; }
{$p}-section { margin-bottom: 6px; }
{$p}-section-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em;
    color: #a1a1aa; border: 0; margin-bottom: 2px; display: block; }
{$p}-section-body { font-size: 10px; color: #52525b; line-height: 1.4; }
{$p}-footer { margin-top: 10px; display: flex; justify-content: space-between; border-top: 1px solid #e4e4e7; padding-top: 6px; }
{$p}-footer-left { font-size: 8px; color: #a1a1aa; }
{$p}-sign-box { text-align: center; min-width: 130px; }
{$p}-sign-line { border-top: 1px solid #18181b; margin-top: 24px; padding-top: 3px; font-size: 8px; font-weight: 600; }
CSS;
    }

    // Design 5 — Contrast: dark header strip + clean body
    return $common . <<<CSS
{$p}-print { padding: 0 0 12px; }
{$p}-header { display: flex; justify-content: space-between; gap: 12px; padding: 12px 14px; margin-bottom: 0;
    background: #18181b; color: #fff; border: 0; }
{$p}-company-name { font-size: 18px; font-weight: 700; letter-spacing: -0.02em; color: #fff; }
{$p}-company-info { font-size: 10px; color: #a1a1aa; line-height: 1.4; }
{$p}-header-right img { filter: brightness(0) invert(1); }
{$p}-title-bar { text-align: left; font-size: 10px; font-weight: 700; letter-spacing: 0.16em; text-transform: uppercase;
    margin: 0; padding: 6px 14px; background: #27272a; color: #e4e4e7; border: 0; }
{$p}-meta-row { display: flex; gap: 0; margin: 0; border-bottom: 1px solid #e4e4e7; }
{$p}-meta-box { flex: 1; border: 0; border-right: 1px solid #e4e4e7; padding: 8px 12px; text-align: left; background: #fafafa; }
{$p}-meta-box:last-child { border-right: 0; }
{$p}-meta-label { font-size: 8px; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600; color: #71717a; }
{$p}-meta-value { font-size: 12px; font-weight: 700; margin-top: 1px; }
{$p}-meta-box.is-total { background: #f4f4f5; }
{$p}-info-row, {$p}-addr-row { display: flex; gap: 0; margin: 0; padding: 0 14px; }
{$p}-info-box, {$p}-addr-box { flex: 1; border: 0; padding: 8px 0; margin-right: 16px; }
{$p}-info-box:last-child, {$p}-addr-box:last-child { margin-right: 0; }
{$p}-info-box-title, {$p}-addr-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
    color: #71717a; margin-bottom: 3px; border: 0; padding: 0; }
{$p}-info-line { font-size: 11px; margin: 0; }
{$p}-info-line strong { min-width: 62px; display: inline-block; font-weight: 500; color: #71717a; }
{$p}-addr-text { font-size: 11px; white-space: pre-line; }
{$p}-items-table { width: calc(100% - 28px); margin: 4px 14px 6px; border-collapse: collapse; border: 0; }
{$p}-items-table th { background: transparent; font-size: 9px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 0.05em; color: #71717a; padding: 6px 6px; border-bottom: 2px solid #18181b; text-align: left; }
{$p}-items-table td { padding: 5px 6px; border-bottom: 1px solid #f4f4f5; font-size: 11px; }
{$p}-totals { width: 250px; margin: 0 14px 8px auto; border: 0; }
{$p}-totals table { width: 100%; border-collapse: collapse; }
{$p}-totals td { padding: 3px 0; font-size: 11px; border: 0; }
{$p}-totals .lbl { text-align: right; font-weight: 500; color: #71717a; padding-right: 12px; }
{$p}-totals .val { text-align: right; font-weight: 600; width: 95px; }
{$p}-totals .grand .lbl, {$p}-totals .grand .val { border-top: 2px solid #18181b; font-weight: 700; padding-top: 5px; }
{$p}-section { margin: 0 14px 6px; }
{$p}-section-title { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em;
    color: #71717a; border: 0; margin-bottom: 2px; display: block; }
{$p}-section-body { font-size: 10px; color: #52525b; }
{$p}-footer { margin: 10px 14px 0; display: flex; justify-content: space-between; border-top: 1px solid #e4e4e7; padding-top: 8px; }
{$p}-footer-left { font-size: 9px; color: #a1a1aa; }
{$p}-sign-box { text-align: center; min-width: 140px; }
{$p}-sign-line { border-top: 1px solid #18181b; margin-top: 28px; padding-top: 3px; font-size: 9px; font-weight: 600; color: #52525b; }
{$p}-letterhead { padding: 8px 14px 0; }
CSS;
}

/**
 * @return list<array{id:int,name:string,hint:string}>
 */
function printDocDesignOptions()
{
    return [
        ['id' => 1, 'name' => 'Design 1', 'hint' => 'Modern clean'],
        ['id' => 2, 'name' => 'Design 2', 'hint' => 'Modern minimal'],
        ['id' => 3, 'name' => 'Design 3', 'hint' => 'Soft card'],
        ['id' => 4, 'name' => 'Design 4', 'hint' => 'Bold split'],
        ['id' => 5, 'name' => 'Design 5', 'hint' => 'Dark contrast'],
    ];
}
