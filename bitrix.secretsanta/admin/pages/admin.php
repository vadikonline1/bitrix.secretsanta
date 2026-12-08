<?php

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Secretsanta\EventService;
use Bitrix\Secretsanta\MailTemplates;
use Bitrix\Secretsanta\Notifier;
use Bitrix\Secretsanta\Permissions;
use Bitrix\Secretsanta\Schema;
use Bitrix\Secretsanta\Settings;

global $USER;

Loader::includeModule('bitrix.secretsanta');

try {
    Schema::migrate();
} catch (\Throwable $exception) {
    // Never block the admin page; the diagnostics card reports problems.
}

if (! ($USER instanceof \CUser)) {
    $APPLICATION->AuthForm('Sesiune Bitrix invalidă.');
    die();
}

if (! Permissions::canManageSettings()) {
    $APPLICATION->AuthForm('Nu aveți acces la administrarea Secret Santa.');
    die();
}

$APPLICATION->SetTitle('Secret Santa');
$ssaAdminCss = <<<'SSA_CSS'
.ssa-wrap{
  --ssa-bg:#f4f7fb;
  --ssa-card:#ffffff;
  --ssa-ink:#0f172a;
  --ssa-muted:#64748b;
  --ssa-line:#e2e8f0;
  --ssa-line-strong:#cbd5e1;
  --ssa-primary:#2563eb;
  --ssa-primary-dark:#1d4ed8;
  --ssa-violet:#7c3aed;
  --ssa-green:#059669;
  --ssa-amber:#d97706;
  --ssa-rose:#e11d48;
  --ssa-radius:20px;
  --ssa-radius-sm:12px;
  --ssa-shadow:0 1px 2px rgba(15,23,42,.04),0 12px 32px rgba(15,23,42,.06);
  --ssa-shadow-lg:0 24px 60px rgba(15,23,42,.18);
  width:100%;max-width:none;margin:0;padding:0 0 44px;color:var(--ssa-ink);
  font-size:13px;line-height:1.5
}
.ssa-wrap *{box-sizing:border-box}
.ssa-wrap a{text-decoration:none}
.ssa-hero{
  position:relative;overflow:hidden;display:flex;justify-content:space-between;align-items:center;
  gap:26px;flex-wrap:wrap;margin:0 0 18px;padding:28px 30px;border-radius:26px;
  background:
    radial-gradient(circle at 12% 18%,rgba(96,165,250,.34),transparent 34%),
    radial-gradient(circle at 88% 8%,rgba(167,139,250,.3),transparent 40%),
    linear-gradient(135deg,#0b1220 0%,#12224a 48%,#2e1065 100%);
  color:#fff;box-shadow:var(--ssa-shadow-lg)
}
.ssa-hero:before{
  content:"";position:absolute;left:-120px;bottom:-180px;width:360px;height:360px;border-radius:50%;
  background:radial-gradient(circle,rgba(59,130,246,.3),transparent 66%);pointer-events:none
}
.ssa-hero:after{
  content:"";position:absolute;right:-70px;top:-120px;width:320px;height:320px;border-radius:50%;
  background:radial-gradient(circle,rgba(255,255,255,.14),transparent 66%);pointer-events:none
}
.ssa-hero-main{display:flex;align-items:flex-start;gap:18px;min-width:0;position:relative;z-index:1}
.ssa-hero-icon{
  display:flex;align-items:center;justify-content:center;flex:0 0 56px;width:56px;height:56px;
  border-radius:17px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);
  color:#bfdbfe;backdrop-filter:blur(8px)
}
.ssa-hero-icon svg{width:28px;height:28px}
.ssa-eyebrow{display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:900;letter-spacing:.09em;text-transform:uppercase;color:#93c5fd}
.ssa-page-title{margin:6px 0 6px;font-size:clamp(26px,3vw,38px);line-height:1.04;letter-spacing:-.035em;color:#fff;font-weight:900}
.ssa-page-subtitle{margin:0;max-width:720px;color:#cbd5e1;font-size:13px;line-height:1.55}
.ssa-hero-side{display:flex;align-items:center;gap:10px;flex-wrap:wrap;position:relative;z-index:1}
.ssa-hero-year{display:flex;flex-direction:column;gap:1px;padding:10px 15px;border-radius:14px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);backdrop-filter:blur(8px)}
.ssa-hero-year span{font-size:9px;text-transform:uppercase;letter-spacing:.09em;color:#bfdbfe;font-weight:900}
.ssa-hero-year strong{font-size:22px;line-height:1.1;color:#fff}
.ssa-hero-state{display:inline-flex;align-items:center;gap:7px;padding:9px 13px;border-radius:999px;background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.16);color:#e2e8f0;font-size:11px;font-weight:800;backdrop-filter:blur(8px)}
.ssa-dot{width:7px;height:7px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 4px rgba(74,222,128,.16)}
.ssa-dot.muted{background:#94a3b8;box-shadow:0 0 0 4px rgba(148,163,184,.16)}
.ssa-toolbar{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin:0 0 18px}
.ssa-tabs{display:inline-flex;gap:5px;padding:5px;background:#e9eef6;border:1px solid #dde5ef;border-radius:14px}
.ssa-tabs a{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:10px;color:#475569;font-weight:900;font-size:12px;transition:background .15s ease,color .15s ease,box-shadow .15s ease}
.ssa-tabs a:hover{color:#1d4ed8;background:#fff}
.ssa-tabs a.active{background:#fff;color:#1d4ed8;box-shadow:0 5px 16px rgba(15,23,42,.1)}
.ssa-tab-icon{display:inline-flex;width:16px;height:16px}
.ssa-tab-icon svg{width:16px;height:16px}
.ssa-yearbar{display:flex;align-items:center;gap:10px;padding:8px 12px;background:#fff;border:1px solid var(--ssa-line);border-radius:14px;box-shadow:0 4px 14px rgba(15,23,42,.04)}
.ssa-yearbar form{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0}
.ssa-yearbar label{font-size:10px;text-transform:uppercase;letter-spacing:.07em;color:#64748b;font-weight:900}
.ssa-yearbar input[type=number]{width:88px;height:34px;padding:6px 9px;border:1px solid #cbd5e1;border-radius:9px;font:inherit;color:#0f172a;background:#fff}
.ssa-yearbar input[type=number]:focus{outline:none;border-color:#93c5fd;box-shadow:0 0 0 3px rgba(59,130,246,.14)}
.ssa-year-list{display:inline-flex;gap:5px;align-items:center;flex-wrap:wrap;padding-left:9px;border-left:1px solid #e2e8f0}
.ssa-year-chip{display:inline-block;padding:5px 9px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:11px;font-weight:900;transition:background .15s ease,color .15s ease}
.ssa-year-chip:hover{background:#e2e8f0;color:#1d4ed8}
.ssa-year-chip.active{background:#1d4ed8;color:#fff}
.ssa-year-nav{display:inline-flex;align-items:center;justify-content:center;width:23px;height:23px;border-radius:7px;background:#f1f5f9;color:#475569;font-size:14px;font-weight:900;line-height:1}
.ssa-year-nav:hover{background:#e2e8f0;color:#1d4ed8}
.ssa-year-count{font-size:10px;color:#94a3b8;font-weight:900;white-space:nowrap}
.ssa-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:0 0 18px}
.ssa-stat{position:relative;overflow:hidden;display:flex;gap:14px;align-items:flex-start;min-width:0;padding:18px;background:#fff;border:1px solid var(--ssa-line);border-radius:18px;box-shadow:var(--ssa-shadow)}
.ssa-stat:before{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:linear-gradient(90deg,#2563eb,#7c3aed)}
.ssa-stat:nth-child(2):before{background:linear-gradient(90deg,#059669,#10b981)}
.ssa-stat:nth-child(3):before{background:linear-gradient(90deg,#7c3aed,#a855f7)}
.ssa-stat:nth-child(4):before{background:linear-gradient(90deg,#d97706,#f59e0b)}
.ssa-stat.good:before{background:linear-gradient(90deg,#059669,#10b981)}
.ssa-stat.bad:before{background:linear-gradient(90deg,#e11d48,#f43f5e)}
.ssa-stat-icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 42px;width:42px;height:42px;border-radius:13px;background:#eff6ff;color:#1d4ed8}
.ssa-stat-icon svg{width:21px;height:21px}
.ssa-stat:nth-child(2) .ssa-stat-icon{background:#ecfdf5;color:#047857}
.ssa-stat:nth-child(3) .ssa-stat-icon{background:#f5f3ff;color:#6d28d9}
.ssa-stat:nth-child(4) .ssa-stat-icon{background:#fff7ed;color:#c2410c}
.ssa-stat.good .ssa-stat-icon{background:#ecfdf5;color:#047857}
.ssa-stat.bad .ssa-stat-icon{background:#fff1f2;color:#be123c}
.ssa-stat-body{min-width:0;flex:1}
.ssa-stat .lbl{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:#64748b;font-weight:900}
.ssa-stat .val{font-size:24px;line-height:1.15;font-weight:900;margin:3px 0 3px;color:#0f172a;word-break:break-word}
.ssa-stat .val .ssa-badge{font-size:10px;vertical-align:middle}
.ssa-stat.good .val{color:#047857}
.ssa-stat.bad .val{color:#be123c}
.ssa-muted{color:#64748b}
.ssa-stack{display:grid;gap:16px;min-width:0}
.ssa-card{min-width:0;margin:0;padding:22px;background:var(--ssa-card);border:1px solid var(--ssa-line);border-radius:var(--ssa-radius);box-shadow:var(--ssa-shadow)}
.ssa-card-header{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;margin:0 0 18px}
.ssa-card-header h2{margin:0 0 4px;font-size:19px;line-height:1.2;color:#0f172a;letter-spacing:-.015em;font-weight:900}
.ssa-card-subtitle{margin:0;color:#64748b;font-size:12px;line-height:1.5}
.ssa-card-icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 40px;width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,#eff6ff,#f5f3ff);color:#4f46e5;border:1px solid #e0e7ff}
.ssa-card-icon svg{width:19px;height:19px}
.ssa-form-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:14px}
.ssa-form-grid > .ssa-row{display:contents}
.ssa-form-grid .field{display:flex;flex-direction:column;gap:6px;min-width:0;margin:0}
.ssa-col-2{grid-column:span 2}
.ssa-col-3{grid-column:span 3}
.ssa-col-4{grid-column:span 4}
.ssa-col-5{grid-column:span 5}
.ssa-col-6{grid-column:span 6}
.ssa-col-7{grid-column:span 7}
.ssa-col-8{grid-column:span 8}
.ssa-col-9{grid-column:span 9}
.ssa-col-12{grid-column:1/-1}
.ssa-form-section{grid-column:1/-1;margin:6px 0 -2px;padding-top:15px;border-top:1px solid #eef2f7}
.ssa-form-section:first-child{margin-top:0;padding-top:0;border-top:0}
.ssa-form-section h3{margin:0;font-size:10px;text-transform:uppercase;letter-spacing:.1em;color:#64748b;font-weight:900}
.ssa-form label{font-weight:900;color:#334155;font-size:11px;letter-spacing:.01em}
.ssa-form input[type=text],.ssa-form input[type=number],.ssa-form input[type=date],.ssa-form input[type=time],.ssa-form input[type=search],.ssa-form textarea,.ssa-form select{
  width:100%;height:auto;box-sizing:border-box;padding:10px 11px;border:1px solid #cbd5e1;border-radius:10px;
  font:inherit;color:#0f172a;background:#fff;transition:border-color .15s ease,box-shadow .15s ease
}
.ssa-form input:focus,.ssa-form textarea:focus,.ssa-form select:focus{outline:none;border-color:#93c5fd;box-shadow:0 0 0 3px rgba(59,130,246,.14)}
.ssa-form textarea{resize:vertical;line-height:1.55}
.ssa-form select[size]{min-height:152px}
.ssa-hint{color:#64748b;font-size:11px;line-height:1.5;margin-top:2px}
.ssa-form-actions{grid-column:1/-1;display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-top:4px;padding-top:16px;border-top:1px solid #eef2f7}
.ssa-field-action{justify-content:flex-end}
.ssa-field-action .ssa-btn{width:100%}
.ssa-btn{
  display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:10px 15px;border:1px solid #cbd5e1;
  border-radius:10px;background:#fff;color:#1f2937;font-weight:900;font-size:12px;cursor:pointer;
  transition:background .15s ease,border-color .15s ease,transform .12s ease,box-shadow .15s ease
}
.ssa-btn:hover{background:#f8fafc;border-color:#94a3b8;transform:translateY(-1px)}
.ssa-btn.primary{background:linear-gradient(135deg,#2563eb,#4f46e5);border:0;color:#fff;box-shadow:0 10px 22px rgba(37,99,235,.22)}
.ssa-btn.primary:hover{background:linear-gradient(135deg,#1d4ed8,#4338ca);box-shadow:0 14px 28px rgba(37,99,235,.28)}
.ssa-btn.danger{background:#fff;border-color:#fda4af;color:#be123c}
.ssa-btn.danger:hover{background:#fff1f2;border-color:#fb7185}
.ssa-btn.sm{padding:6px 10px;font-size:11px;border-radius:8px}
.ssa-btn-icon{display:inline-flex;width:15px;height:15px}
.ssa-btn-icon svg{width:15px;height:15px}
.ssa-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;margin:0 0 12px}
.ssa-actions form{margin:0;min-width:0}
.ssa-actions .ssa-btn{width:100%;justify-content:flex-start;text-align:left}
.ssa-alert{margin:0 0 14px;padding:13px 15px;border:1px solid #fde68a;background:#fffbeb;color:#92400e;border-radius:12px;font-size:12px;line-height:1.55}
.ssa-badge{display:inline-block;padding:4px 9px;border-radius:999px;font-size:10px;font-weight:900;letter-spacing:.03em;white-space:nowrap}
.ssa-badge.open{background:#dcfce7;color:#047857}
.ssa-badge.upcoming{background:#e0f2fe;color:#0369a1}
.ssa-badge.closed{background:#fef3c7;color:#92400e}
.ssa-badge.drawn{background:#ede9fe;color:#6d28d9}
.ssa-badge.insufficient{background:#fee2e2;color:#b91c1c}
.ssa-badge.odd{background:#ffedd5;color:#c2410c}
.ssa-badge.hold{background:#e0f2fe;color:#0369a1}
.ssa-badge.cancelled{background:#e2e8f0;color:#475569}
.ssa-add-participant{margin:0 0 18px;padding:16px;border:1px solid #dbe4f0;background:#f8fbff;border-radius:14px}
.ssa-add-participant .ssa-form-grid{gap:12px}
.ssa-user-picker{display:grid;gap:8px}
.ssa-table-wrap{overflow-x:auto;border:1px solid #e2e8f0;border-radius:14px}
.ssa-table{width:100%;border-collapse:collapse;min-width:720px}
.ssa-table th,.ssa-table td{padding:12px 13px;border-bottom:1px solid #eef2f7;text-align:left;vertical-align:middle}
.ssa-table th{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:#64748b;background:#f8fafc;font-weight:900;position:sticky;top:0;z-index:1}
.ssa-table tbody tr:hover td{background:#fbfdff}
.ssa-table tbody tr:last-child td{border-bottom:none}
.ssa-person{display:flex;align-items:center;gap:11px;min-width:0}
.ssa-avatar{display:inline-flex;align-items:center;justify-content:center;flex:0 0 36px;width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,#1d4ed8,#7c3aed);color:#fff;font-size:11px;font-weight:900;letter-spacing:.03em;box-shadow:0 5px 12px rgba(37,99,235,.2)}
.ssa-person-name{font-weight:900;color:#0f172a;line-height:1.25}
.ssa-person-email{color:#64748b;font-size:11px;line-height:1.35;word-break:break-all}
.ssa-inline-form{display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin:0}
.ssa-inline-form select{padding:7px 9px;border:1px solid #cbd5e1;border-radius:8px;font:inherit;background:#fff;color:#0f172a}
.ssa-pagination{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap;margin-top:16px;padding-top:16px;border-top:1px solid #eef2f7}
.ssa-pagination-info{color:#64748b;font-size:12px}
.ssa-pagination-info b{color:#0f172a}
.ssa-pagination-links{display:flex;gap:5px;align-items:center;flex-wrap:wrap}
.ssa-page-btn{display:inline-flex;align-items:center;justify-content:center;min-width:33px;height:33px;padding:0 9px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#334155;font-size:12px;font-weight:900}
.ssa-page-btn:hover{background:#f8fafc;border-color:#94a3b8;color:#1d4ed8}
.ssa-page-btn.active{background:#1d4ed8;border-color:#1d4ed8;color:#fff;box-shadow:0 5px 12px rgba(29,78,216,.2)}
.ssa-page-ellipsis{color:#94a3b8;padding:0 3px;font-weight:900}
.ssa-empty{padding:24px;border:1px dashed #cbd5e1;border-radius:14px;color:#64748b;background:#f8fafc;text-align:center}
.ssa-empty-event{border-color:#bfdbfe;background:#eff6ff;text-align:left;margin-bottom:16px}
.ssa-empty-event h2{margin:0 0 6px;font-size:18px;color:#0f172a}
.ssa-empty-event p{margin:0;color:#475569}
.ssa-diagnostics{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin-bottom:14px}
.ssa-diagnostics > div{padding:9px 10px;border-radius:10px;background:#f8fafc;border:1px solid #eef2f7;font-size:11px;color:#64748b;min-width:0}
.ssa-diagnostics b{color:#0f172a}
.ssa-pre{margin:8px 0 0;padding:12px 14px;background:#0b1220;color:#dbeafe;border-radius:10px;font-size:11px;line-height:1.6;max-height:190px;overflow:auto;white-space:pre-wrap}
.ssa-pre + .ssa-pre{margin-top:10px}
@media (max-width:1200px){
  .ssa-stats{grid-template-columns:repeat(2,minmax(0,1fr))}
  .ssa-diagnostics{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width:860px){
  .ssa-hero{padding:22px;align-items:flex-start}
  .ssa-hero-side{width:100%}
  .ssa-page-title{font-size:28px}
  .ssa-toolbar{align-items:stretch}
  .ssa-tabs{width:100%}
  .ssa-tabs a{flex:1;justify-content:center}
  .ssa-yearbar{width:100%}
  .ssa-yearbar form{width:100%}
  .ssa-stats{grid-template-columns:1fr}
  .ssa-card{padding:17px}
  .ssa-card-header{gap:10px}
  .ssa-form-grid{grid-template-columns:1fr}
  .ssa-form-grid .ssa-col-2,.ssa-form-grid .ssa-col-3,.ssa-form-grid .ssa-col-4,
  .ssa-form-grid .ssa-col-5,.ssa-form-grid .ssa-col-6,.ssa-form-grid .ssa-col-7,
  .ssa-form-grid .ssa-col-8,.ssa-form-grid .ssa-col-9,.ssa-form-grid .ssa-col-12{grid-column:1/-1}
  .ssa-actions{grid-template-columns:1fr}
  .ssa-diagnostics{grid-template-columns:1fr 1fr}
  .ssa-table{min-width:720px}
  .ssa-participants-table{min-width:0}
  .ssa-participants-table th:nth-child(3),
  .ssa-participants-table td:nth-child(3),
  .ssa-participants-table th:nth-child(4),
  .ssa-participants-table td:nth-child(4){display:none}
  .ssa-inline-form{flex-wrap:nowrap}
  .ssa-inline-form select{max-width:112px}
}
@media (max-width:560px){
  .ssa-wrap{padding:0 0 30px}
  .ssa-hero{padding:19px;border-radius:20px}
  .ssa-hero-main{gap:13px}
  .ssa-hero-icon{flex:0 0 46px;width:46px;height:46px;border-radius:14px}
  .ssa-hero-icon svg{width:23px;height:23px}
  .ssa-page-title{font-size:24px}
  .ssa-diagnostics{grid-template-columns:1fr}
  .ssa-pagination{align-items:flex-start}
}

SSA_CSS;

function ssa_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ssa_url(string $tab, int $year): string
{
    return '/bitrix/admin/bitrix_secretsanta_admin.php?tab='.urlencode($tab)
        .'&year='.$year.'&lang='.urlencode((string) LANGUAGE_ID);
}

function ssa_redirect(string $tab, int $year, string $type, string $message, ?int $page = null): void
{
    $_SESSION['SECRETSANTA_ADMIN_FLASH'] = ['type' => $type, 'message' => $message];
    $url = ssa_url($tab, $year);
    if ($tab === 'participants' && $page !== null) {
        $url .= '&page='.max(1, $page);
    }
    LocalRedirect($url);
    exit;
}

function ssa_icon(string $name): string
{
    static $icons = null;
    if ($icons === null) {
        $icons = [
            'status' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.2 2.2 4.8-5.2"/></svg>',
            'sparkles' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 1.8 4.2L18 9l-4.2 1.8L12 15l-1.8-4.2L6 9l4.2-1.8L12 3Z"/><path d="m19 14 .9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9L19 14Z"/><path d="m5 13 .7 1.6L7.5 16l-1.8.7L5 18.5l-.7-1.8L2.5 16l1.8-.4L5 13Z"/></svg>',
            'refresh' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M3 21v-5h5"/><path d="M21 3v5h-5"/></svg>',
            'send' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>',
            'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>',
            'mail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>',
            'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg>',
            'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
            'chart' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V5"/><path d="M4 19h16"/><path d="m8 16 3-4 3 2 5-7"/></svg>',
            'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
            'gift' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M5 12v9h14v-9"/><path d="M7.5 8a2.5 2.5 0 1 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 1 1 0 5"/></svg>',
            'calendar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>',
            'x' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 6 12 12M18 6 6 18"/></svg>',
            'settings' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.88l.06.06-1.42 1.42-.06-.06a1.7 1.7 0 0 0-1.88-.34 1.7 1.7 0 0 0-1.03 1.56V20h-2v-.48a1.7 1.7 0 0 0-1.03-1.56 1.7 1.7 0 0 0-1.88.34l-.06.06-1.42-1.42.06-.06A1.7 1.7 0 0 0 9.4 15a1.7 1.7 0 0 0-1.56-1.03H7v-2h.84A1.7 1.7 0 0 0 9.4 10.9a1.7 1.7 0 0 0-.34-1.88l-.06-.06 1.42-1.42.06.06a1.7 1.7 0 0 0 1.88.34A1.7 1.7 0 0 0 13.4 6.4V6h2v.4a1.7 1.7 0 0 0 1.03 1.56 1.7 1.7 0 0 0 1.88-.34l.06-.06 1.42 1.42-.06.06a1.7 1.7 0 0 0-.34 1.88A1.7 1.7 0 0 0 20.6 12H21v2h-.4A1.7 1.7 0 0 0 19.4 15Z"/></svg>',
        ];
    }

    return $icons[$name] ?? '';
}

function ssa_initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_substr($part, 0, 1);
    }

    return mb_strtoupper($initials !== '' ? $initials : '?');
}

function ssa_datetime(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '—';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('d.m.Y H:i', $timestamp);
}

$allowedTabs = ['event', 'participants'];
$tab = (string) ($_GET['tab'] ?? 'event');
if (! in_array($tab, $allowedTabs, true)) {
    $tab = 'event';
}

$year = (int) ($_GET['year'] ?? 0);
if ($year < 2000 || $year > 2100) {
    $year = Settings::currentYear();
}

$page = max(1, (int) ($_GET['page'] ?? 1));

$notice = '';
$error = '';

if (! empty($_SESSION['SECRETSANTA_ADMIN_FLASH']) && is_array($_SESSION['SECRETSANTA_ADMIN_FLASH'])) {
    $flash = $_SESSION['SECRETSANTA_ADMIN_FLASH'];
    unset($_SESSION['SECRETSANTA_ADMIN_FLASH']);

    if (($flash['type'] ?? '') === 'error') {
        $error = (string) ($flash['message'] ?? '');
    } else {
        $notice = (string) ($flash['message'] ?? '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ! empty($_POST['ss_action'])) {
    if (! check_bitrix_sessid()) {
        ssa_redirect($tab, $year, 'error', 'Sesiunea a expirat. Reîncărcați pagina.');
    }

    $action = is_string($_POST['ss_action']) ? $_POST['ss_action'] : '';

    try {
        switch ($action) {
            case 'save_event':
                $targetYear = (int) ($_POST['YEAR'] ?? $year);
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $result = EventService::saveEvent($_POST, $eventId > 0 ? $eventId : null);

                ssa_redirect(
                    'event',
                    $targetYear,
                    $result['ok'] ? 'ok' : 'error',
                    $result['message']
                );
                break;

            case 'finalize':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $result = EventService::finalize($eventId, true, true);
                ssa_redirect('event', $year, $result['ok'] ? 'ok' : 'error', $result['message']);
                break;

            case 'reset_draw':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $result = EventService::resetDraw($eventId);
                ssa_redirect('event', $year, $result['ok'] ? 'ok' : 'error', $result['message']);
                break;

            case 'reopen_voting':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $result = EventService::reopenVoting($eventId);
                ssa_redirect('event', $year, $result['ok'] ? 'ok' : 'error', $result['message']);
                break;

            case 'set_participant':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $participantUserId = (int) ($_POST['USER_ID'] ?? 0);
                $choice = is_string($_POST['PARTICIPATES'] ?? '') ? (string) $_POST['PARTICIPATES'] : 'Y';
                $result = EventService::adminSetParticipant($eventId, $participantUserId, $choice);
                ssa_redirect('participants', $year, $result['ok'] ? 'ok' : 'error', $result['message'], $page);
                break;

            case 'notify_assignments':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $sent = EventService::notifyAssignments($eventId);
                $message = $sent > 0
                    ? 'Au fost trimise '.$sent.' notificări de repartizare.'
                    : 'Nu existau notificări de repartizare în așteptare (sau notificările sunt dezactivate).';
                ssa_redirect('event', $year, 'ok', $message);
                break;

            case 'notify_event_day':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $sent = EventService::notifyEventDay($eventId, true);
                $message = $sent > 0
                    ? 'Au fost trimise '.$sent.' notificări pentru ziua evenimentului.'
                    : 'Nu existau notificări pentru ziua evenimentului de trimis (verificați data evenimentului și participanții).';
                ssa_redirect('event', $year, 'ok', $message);
                break;

            case 'test_notification':
                $result = Notifier::test(Permissions::userId());
                ssa_redirect(
                    'event',
                    $year,
                    $result['ok'] ? 'ok' : 'error',
                    $result['ok']
                        ? 'Notificarea de test a fost trimisă.'
                        : 'Notificarea de test nu a putut fi trimisă. Verificați modulul im.'
                );
                break;

            default:
                ssa_redirect($tab, $year, 'error', 'Acțiune necunoscută.');
        }
    } catch (\Throwable $exception) {
        ssa_redirect($tab, $year, 'error', 'Eroare: '.$exception->getMessage());
    }
}

$event = null;
$counts = ['total' => 0, 'yes' => 0, 'no' => 0, 'assigned' => 0, 'notified' => 0];

try {
    $event = EventService::forYear($year);
    if ($event) {
        $counts = EventService::counts((int) $event['ID']);
    }
} catch (\Throwable $exception) {
    $error = 'Datele modulului nu au putut fi încărcate: '.$exception->getMessage();
}

$defaults = EventService::defaultsForYear($year);
$state = $event ? EventService::state($event) : 'none';

$years = [];
try {
    $rows = \Bitrix\Secretsanta\EventTable::getList(['select' => ['EVENT_YEAR'], 'order' => ['EVENT_YEAR' => 'DESC']])->fetchAll();
    foreach ($rows as $row) {
        $years[] = (int) $row['EVENT_YEAR'];
    }
} catch (\Throwable $exception) {
}

$yearList = $years;
if (! in_array($year, $yearList, true)) {
    $yearList[] = $year;
}
rsort($yearList);
$yearCount = count($yearList);
$yearWindow = $yearList;
$yearHasPrev = false;
$yearHasNext = false;
$yearPrev = null;
$yearNext = null;

if ($yearCount > 3) {
    $currentYearIndex = array_search($year, $yearList, true);
    if ($currentYearIndex === false) {
        $currentYearIndex = 0;
    }

    $yearWindowStart = max(0, min($currentYearIndex - 1, $yearCount - 3));
    $yearWindow = array_slice($yearList, $yearWindowStart, 3);
    $yearHasPrev = $yearWindowStart > 0;
    $yearHasNext = $yearWindowStart + 3 < $yearCount;
    $yearPrev = $yearHasPrev ? $yearList[$yearWindowStart - 1] : null;
    $yearNext = $yearHasNext ? $yearList[$yearWindowStart + 3] : null;
}

require_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_after.php';

if ($error !== '') {
    CAdminMessage::ShowMessage(['MESSAGE' => $error, 'TYPE' => 'ERROR']);
}
if ($notice !== '') {
    CAdminMessage::ShowMessage(['MESSAGE' => $notice, 'TYPE' => 'OK']);
}
?>
<style><?= $ssaAdminCss ?></style>
<div class="ssa-wrap">
    <header class="ssa-hero">
        <div class="ssa-hero-main">
            <span class="ssa-hero-icon"><?= ssa_icon('sparkles') ?></span>
            <div>
                <span class="ssa-eyebrow">Servicii → Secret Santa</span>
                <h1 class="ssa-page-title">Panou Secret Santa</h1>
                <p class="ssa-page-subtitle">Configurează evenimentul, urmărește participanții și trimite notificările dintr-un singur loc.</p>
            </div>
        </div>
        <div class="ssa-hero-side">
            <div class="ssa-hero-year"><span>Anul activ</span><strong><?= (int) $year ?></strong></div>
            <div class="ssa-hero-state"><span class="ssa-dot <?= $event ? '' : 'muted' ?>"></span><?= ssa_h($event ? EventService::statusLabel($state) : 'Fără eveniment') ?></div>
        </div>
    </header>

    <div class="ssa-toolbar">
        <div class="ssa-tabs">
            <a href="<?= ssa_h(ssa_url('event', $year)) ?>" class="<?= $tab === 'event' ? 'active' : '' ?>">
                <span class="ssa-tab-icon"><?= ssa_icon('settings') ?></span> Setări
            </a>
            <a href="<?= ssa_h(ssa_url('participants', $year)) ?>" class="<?= $tab === 'participants' ? 'active' : '' ?>">
                <span class="ssa-tab-icon"><?= ssa_icon('users') ?></span> Participanți
            </a>
        </div>

        <div class="ssa-yearbar">
            <form method="get" action="/bitrix/admin/bitrix_secretsanta_admin.php">
                <input type="hidden" name="tab" value="<?= ssa_h($tab) ?>">
                <input type="hidden" name="lang" value="<?= ssa_h(LANGUAGE_ID) ?>">
                <label for="ssa-year">Anul:</label>
                <input id="ssa-year" type="number" name="year" min="2000" max="2100" value="<?= (int) $year ?>">
                <button class="ssa-btn" type="submit">Încarcă</button>
                <?php if ($yearCount > 0): ?>
                    <span class="ssa-year-list">
                        <?php if ($yearCount > 3 && $yearHasPrev && $yearPrev !== null): ?>
                            <a href="<?= ssa_h(ssa_url($tab, (int) $yearPrev)) ?>" class="ssa-year-nav" aria-label="Anii anteriori">‹</a>
                        <?php endif; ?>
                        <?php foreach ($yearWindow as $existingYear): ?>
                            <a href="<?= ssa_h(ssa_url($tab, (int) $existingYear)) ?>" class="ssa-year-chip <?= (int) $existingYear === (int) $year ? 'active' : '' ?>"><?= (int) $existingYear ?></a>
                        <?php endforeach; ?>
                        <?php if ($yearCount > 3 && $yearHasNext && $yearNext !== null): ?>
                            <a href="<?= ssa_h(ssa_url($tab, (int) $yearNext)) ?>" class="ssa-year-nav" aria-label="Anii următori">›</a>
                        <?php endif; ?>
                        <?php if ($yearCount > 3): ?>
                            <span class="ssa-year-count"><?= (int) $yearCount ?> ani</span>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
            </form>
        </div>
    </div>

<?php if ($tab === 'event'): ?>
    <?php if (! $event): ?>
        <div class="ssa-card ssa-empty-event">
            <h2>Nu există eveniment pentru anul <?= (int) $year ?></h2>
            <p>Poți crea evenimentul cu perioada implicită <b>01.12.<?= (int) $year ?> – 31.12.<?= (int) $year ?></b>. După creare poți modifica toate detaliile.</p>
        </div>
    <?php else: ?>
        <div class="ssa-stats">
            <div class="ssa-stat">
                <span class="ssa-stat-icon"><?= ssa_icon('status') ?></span>
                <div class="ssa-stat-body">
                    <div class="lbl">Stare</div>
                    <div class="val"><span class="ssa-badge <?= ssa_h($state) ?>"><?= ssa_h(EventService::statusLabel($state)) ?></span></div>
                    <div class="ssa-muted"><?= ssa_h(EventService::periodLabel($event)) ?></div>
                </div>
            </div>
            <div class="ssa-stat">
                <span class="ssa-stat-icon"><?= ssa_icon('users') ?></span>
                <div class="ssa-stat-body">
                    <div class="lbl">Participanți</div>
                    <div class="val"><?= (int) $counts['yes'] ?></div>
                    <div class="ssa-muted"><?= (int) $counts['no'] ?> au refuzat · <?= (int) $counts['total'] ?> răspunsuri</div>
                </div>
            </div>
            <div class="ssa-stat">
                <span class="ssa-stat-icon"><?= ssa_icon('gift') ?></span>
                <div class="ssa-stat-body">
                    <div class="lbl">Repartizare</div>
                    <div class="val"><?= (int) $counts['assigned'] ?></div>
                    <div class="ssa-muted"><?= (int) $counts['notified'] ?> notificate</div>
                </div>
            </div>
            <div class="ssa-stat">
                <span class="ssa-stat-icon"><?= ssa_icon('calendar') ?></span>
                <div class="ssa-stat-body">
                    <div class="lbl">Ziua evenimentului</div>
                    <div class="val"><?= $event['EVENT_DATE'] ? ssa_h(EventService::formatDate(EventService::dateString($event['EVENT_DATE']))) : '—' ?></div>
                    <div class="ssa-muted"><?= $event['EVENT_DATE'] ? 'notificare la '.ssa_h(Settings::eventNotifyTime()) : 'necompletată' ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="ssa-stack">
    <div class="ssa-card">
        <div class="ssa-card-header">
            <div>
                <h2><?= $event ? 'Detaliile evenimentului' : 'Creează evenimentul' ?></h2>
                <p class="ssa-card-subtitle">Titlul, descrierea, perioada de înscriere și detaliile zilei evenimentului.</p>
            </div>
            <span class="ssa-card-icon"><?= ssa_icon('settings') ?></span>
        </div>
        <form method="post" class="ssa-form">
            <?= bitrix_sessid_post() ?>
            <input type="hidden" name="ss_action" value="save_event">
            <input type="hidden" name="EVENT_ID" value="<?= $event ? (int) $event['ID'] : 0 ?>">

            <div class="ssa-form-grid">
            <div class="ssa-form-section"><h3>Informații generale</h3></div>
            <div class="ssa-row ssa-row-general">
                <div class="field ssa-col-2">
                    <label>Anul</label>
                    <input type="number" name="YEAR" min="2000" max="2100" value="<?= (int) ($event['EVENT_YEAR'] ?? $defaults['YEAR']) ?>" required>
                </div>
                <div class="field ssa-col-6">
                    <label>Titlul evenimentului</label>
                    <input type="text" name="TITLE" value="<?= ssa_h($event['TITLE'] ?? $defaults['TITLE']) ?>" required>
                </div>
                <div class="field ssa-col-4">
                    <label>Buget recomandat</label>
                    <input type="text" name="BUDGET" value="<?= ssa_h($event['BUDGET'] ?? '') ?>" placeholder="ex. 200 MDL">
                </div>
            </div>

            <div class="ssa-form-section"><h3>Descriere</h3></div>
            <div class="field ssa-col-12">
                <label>Descrierea evenimentului</label>
                <textarea name="DESCRIPTION" rows="4" placeholder="Textul afișat pe pagina publică și în notificarea de repartizare."><?= ssa_h($event['DESCRIPTION'] ?? $defaults['DESCRIPTION']) ?></textarea>
            </div>

            <div class="ssa-form-section"><h3>Perioada de înscriere</h3></div>
            <div class="ssa-row ssa-row-period">
                <div class="field ssa-col-4">
                    <label>Începutul înscrierii</label>
                    <input type="date" name="REG_START" value="<?= ssa_h($event ? EventService::dateString($event['REG_START']) : $defaults['REG_START']) ?>" required>
                </div>
                <div class="field ssa-col-4">
                    <label>Sfârșitul înscrierii</label>
                    <input type="date" name="REG_END" value="<?= ssa_h($event ? EventService::dateString($event['REG_END']) : $defaults['REG_END']) ?>" required>
                </div>
                <div class="field ssa-col-4">
                    <label>Ora limită în ultima zi</label>
                    <input type="time" name="REG_END_TIME" value="<?= ssa_h($event ? (string) $event['REG_END_TIME'] : $defaults['REG_END_TIME']) ?>" required>
                </div>
            </div>

            <div class="ssa-form-section"><h3>Ziua evenimentului</h3></div>
            <div class="ssa-row">
                <div class="field ssa-col-4">
                    <label>Ziua evenimentului (opțional)</label>
                    <input type="date" name="EVENT_DATE" value="<?= ssa_h($event && $event['EVENT_DATE'] ? EventService::dateString($event['EVENT_DATE']) : '') ?>">
                    <div class="ssa-hint">Pe această dată se trimite notificarea cu detaliile de mai jos. Recomandat după sfârșitul perioadei de înscriere.</div>
                </div>
            </div>

            <div class="field ssa-col-8">
                <label>Detalii ziua evenimentului</label>
                <textarea name="EVENT_DETAILS" rows="6" placeholder="Data, ora, locația unde ne adunăm și alte detalii utile."><?= ssa_h($event['EVENT_DETAILS'] ?? '') ?></textarea>
                <div class="ssa-hint">Textul este trimis participanților pe data evenimentului, la ora configurată în setările modulului.</div>
            </div>

            <div class="ssa-form-actions ssa-col-12">
                <button class="ssa-btn primary" type="submit"><span class="ssa-btn-icon"><?= ssa_icon('check') ?></span> <?= $event ? 'Salvează modificările' : 'Creează evenimentul' ?></button>
                <?php if ($event): ?>
                    <span class="ssa-muted">Stare curentă: <?= ssa_h(EventService::statusLabel($state)) ?></span>
                <?php endif; ?>
            </div>
            </div>
        </form>
    </div>

    <?php if ($event): ?>
        <div class="ssa-card">
            <div class="ssa-card-header">
                <div>
                    <h2>Repartizare</h2>
                    <p class="ssa-card-subtitle">Perechi random, număr par de participanți, notificări pe portal și email.</p>
                </div>
                <span class="ssa-card-icon"><?= ssa_icon('gift') ?></span>
            </div>
            <?php if (in_array((string) $event['STATUS'], [EventService::STATUS_INSUFFICIENT, EventService::STATUS_ODD, EventService::STATUS_HOLD], true)): ?>
                <div class="ssa-alert">
                    Evenimentul nu este în stare de vot. Dacă ați setat o perioadă de înscriere curentă,
                    apăsați <b>Redeschide votarea</b> pentru ca utilizatorii să poată alege din nou.
                </div>
            <?php endif; ?>
            <div class="ssa-actions">
                <?php if (in_array((string) $event['STATUS'], [EventService::STATUS_INSUFFICIENT, EventService::STATUS_ODD, EventService::STATUS_HOLD], true)): ?>
                    <form method="post" onsubmit="return confirm('Redeschizi votarea? Statusul evenimentului devine Înscriere deschisă.');">
                        <?= bitrix_sessid_post() ?>
                        <input type="hidden" name="ss_action" value="reopen_voting">
                        <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                        <button class="ssa-btn primary" type="submit"><span class="ssa-btn-icon"><?= ssa_icon('refresh') ?></span> Redeschide votarea</button>
                    </form>
                <?php endif; ?>

                <form method="post" onsubmit="return confirm('Finalizezi repartizarea acum? Numărul participanților trebuie să fie par. Dacă există deja o repartizare, aceasta va fi înlocuită și notificările vor fi retrimise.');">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="ss_action" value="finalize">
                    <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                    <button class="ssa-btn primary" type="submit"><span class="ssa-btn-icon"><?= ssa_icon('gift') ?></span> Finalizează repartizarea acum</button>
                </form>

                <?php if ((int) $counts['assigned'] > 0): ?>
                    <form method="post" onsubmit="return confirm('Ștergi repartizarea? Voturile pot fi corectate în tabul Participanți, apoi repartizarea se poate face din nou. Notificările deja trimise nu pot fi retrase.');">
                        <?= bitrix_sessid_post() ?>
                        <input type="hidden" name="ss_action" value="reset_draw">
                        <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                        <button class="ssa-btn danger" type="submit"><span class="ssa-btn-icon"><?= ssa_icon('x') ?></span> Șterge repartizarea (pentru corecturi)</button>
                    </form>
                <?php endif; ?>

                <form method="post">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="ss_action" value="notify_assignments">
                    <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                    <button class="ssa-btn" type="submit"><span class="ssa-btn-icon"><?= ssa_icon('send') ?></span> Retrimite notificările netrimise</button>
                </form>

                <form method="post">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="ss_action" value="notify_event_day">
                    <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                    <button class="ssa-btn" type="submit"><span class="ssa-btn-icon"><?= ssa_icon('calendar') ?></span> Trimite notificarea zilei evenimentului acum</button>
                </form>

                <form method="post">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="ss_action" value="test_notification">
                    <button class="ssa-btn" type="submit"><span class="ssa-btn-icon"><?= ssa_icon('mail') ?></span> Trimite notificare de test</button>
                </form>
            </div>
            <div class="ssa-hint">
                Repartizarea se face automat (dacă este activată) în ziua următoare după <b>Sfârșitul înscrierii</b>,
                dacă numărul participanților este par. Agentul rulează la fiecare 15 minute.
                Notificarea zilei evenimentului se trimite pe data evenimentului, la ora <?= ssa_h(Settings::eventNotifyTime()) ?>.
            </div>
        </div>

        <div class="ssa-card">
            <div class="ssa-card-header">
                <div>
                    <h2>Diagnostic</h2>
                    <p class="ssa-card-subtitle">Starea modulelor, tabelelor și ultimele notificări.</p>
                </div>
                <span class="ssa-card-icon"><?= ssa_icon('status') ?></span>
            </div>
            <?php $diagnostics = Schema::ensureUpToDate(); ?>
            <div class="ssa-diagnostics">
                <div>im: <b><?= Loader::includeModule('im') ? 'da' : 'nu' ?></b></div>
                <div>pull: <b><?= Loader::includeModule('pull') ? 'da' : 'nu' ?></b></div>
                <div>notificări portal: <b><?= Settings::notificationsEnabled() ? 'activate' : 'dezactivate' ?></b></div>
                <div>notificări email: <b><?= Settings::emailNotificationsEnabled() ? 'activate' : 'dezactivate' ?></b></div>
                <div>șablon email: <b><?= MailTemplates::isInstalled() ? 'instalat' : 'lipsește' ?></b></div>
                <div>repartizare automată: <b><?= Settings::autoDraw() ? 'da' : 'nu' ?></b></div>
                <div>agent: <b>la fiecare 15 minute</b></div>
                <div>notificări de repartizare: <b><?= (int) $counts['notified'] ?>/<?= (int) $counts['assigned'] ?></b></div>
            </div>
            <pre class="ssa-pre"><?= ssa_h(implode("\n", $diagnostics['report'])) ?></pre>
            <?php if (Notifier::lastLog() !== ''): ?>
                <pre class="ssa-pre"><?= ssa_h(Notifier::lastLog()) ?></pre>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    </div>

<?php elseif ($tab === 'participants'): ?>
    <div class="ssa-stats">
        <div class="ssa-stat">
            <span class="ssa-stat-icon"><?= ssa_icon('users') ?></span>
            <div class="ssa-stat-body"><div class="lbl">Răspunsuri</div><div class="val"><?= (int) $counts['total'] ?></div></div>
        </div>
        <div class="ssa-stat good">
            <span class="ssa-stat-icon"><?= ssa_icon('status') ?></span>
            <div class="ssa-stat-body"><div class="lbl">Participă</div><div class="val"><?= (int) $counts['yes'] ?></div></div>
        </div>
        <div class="ssa-stat bad">
            <span class="ssa-stat-icon"><?= ssa_icon('x') ?></span>
            <div class="ssa-stat-body"><div class="lbl">Nu participă</div><div class="val"><?= (int) $counts['no'] ?></div></div>
        </div>
        <div class="ssa-stat">
            <span class="ssa-stat-icon"><?= ssa_icon('gift') ?></span>
            <div class="ssa-stat-body"><div class="lbl">Repartizare</div><div class="val"><?= (int) $counts['assigned'] ?></div><div class="ssa-muted"><?= (int) $counts['notified'] ?> notificate</div></div>
        </div>
    </div>

    <div class="ssa-stack">
    <div class="ssa-card">
        <div class="ssa-card-header">
            <div>
                <h2>Adaugă sau corectează voturi</h2>
                <p class="ssa-card-subtitle">Caută un utilizator și setează votul pentru anul <?= (int) $year ?>.</p>
            </div>
            <span class="ssa-card-icon"><?= ssa_icon('users') ?></span>
        </div>
        <?php if (! $event): ?>
            <div class="ssa-empty">Nu există eveniment pentru acest an.</div>
        <?php else: ?>
            <?php $isDrawn = (string) $event['STATUS'] === EventService::STATUS_DRAWN; ?>
            <?php if ($isDrawn): ?>
                <div class="ssa-alert">
                    Repartizarea este deja făcută. Pentru a modifica voturile, ștergeți repartizarea din tabul
                    <b>Setări</b>, corectați aici, apoi finalizați din nou.
                </div>
            <?php else: ?>
                <?php if (in_array((string) $event['STATUS'], [EventService::STATUS_ODD, EventService::STATUS_INSUFFICIENT, EventService::STATUS_HOLD], true)): ?>
                    <div class="ssa-alert">
                        După ce corectați voturile, deschideți tabul <b>Setări</b> și apăsați
                        <b>Finalizează repartizarea acum</b>.
                    </div>
                <?php endif; ?>
                <?php
                $allUsers = [];
                try {
                    $userRows = Application::getConnection()->query(
                        "SELECT ID, NAME, LAST_NAME, EMAIL, LOGIN, EXTERNAL_AUTH_ID FROM b_user WHERE ACTIVE = 'Y' ORDER BY LAST_NAME ASC, NAME ASC LIMIT 1000"
                    )->fetchAll() ?: [];

                    foreach ($userRows as $portalUserRow) {
                        $login = strtolower((string) ($portalUserRow['LOGIN'] ?? ''));
                        $externalAuth = strtolower((string) ($portalUserRow['EXTERNAL_AUTH_ID'] ?? ''));

                        if (str_starts_with($login, 'imopenlines_wgt_')) {
                            continue;
                        }
                        if (in_array($externalAuth, ['bot', 'imconnector', 'replica', 'shop', 'controller', 'smtp'], true)) {
                            continue;
                        }

                        $allUsers[] = $portalUserRow;
                    }
                } catch (\Throwable $exception) {
                    $allUsers = [];
                }
                ?>
                <?php if ($allUsers !== []): ?>
                    <form method="post" class="ssa-form ssa-add-participant">
                        <?= bitrix_sessid_post() ?>
                        <input type="hidden" name="ss_action" value="set_participant">
                        <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                        <div class="ssa-form-grid">
                            <div class="field ssa-col-6">
                                <label for="ssa-user-search">Adaugă sau modifică un utilizator</label>
                                <div class="ssa-user-picker">
                                    <input type="search" id="ssa-user-search" class="ssa-user-search" placeholder="Caută după nume sau email..." autocomplete="off">
                                    <select name="USER_ID" id="ssa-user-select" required size="6">
                                        <option value="">Alege utilizatorul...</option>
                                        <?php foreach ($allUsers as $portalUser): ?>
                                            <?php
                                            $portalName = trim((string) ($portalUser['LAST_NAME'] ?? '').' '.(string) ($portalUser['NAME'] ?? ''));
                                            if ($portalName === '') {
                                                $portalName = (string) ($portalUser['LOGIN'] ?? ('#'.(int) $portalUser['ID']));
                                            }
                                            ?>
                                            <option value="<?= (int) $portalUser['ID'] ?>"><?= ssa_h($portalName) ?><?= ! empty($portalUser['EMAIL']) ? ' — '.ssa_h((string) $portalUser['EMAIL']) : '' ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="ssa-hint">Tastați în câmpul de căutare pentru a filtra lista.</div>
                            </div>
                            <div class="field ssa-col-3">
                                <label>Vot</label>
                                <select name="PARTICIPATES">
                                    <option value="Y">Participă</option>
                                    <option value="N">Nu participă</option>
                                </select>
                            </div>
                            <div class="field ssa-col-3 ssa-field-action">
                                <button class="ssa-btn primary" type="submit"><span class="ssa-btn-icon"><?= ssa_icon('check') ?></span> Salvează votul</button>
                            </div>
                        </div>
                    </form>
                    <script>
                    (function () {
                        var search = document.getElementById('ssa-user-search');
                        var select = document.getElementById('ssa-user-select');
                        if (!search || !select) { return; }
                        var options = Array.prototype.slice.call(select.options);
                        search.addEventListener('input', function () {
                            var query = search.value.toLowerCase().trim();
                            var firstMatch = null;
                            options.forEach(function (option) {
                                if (!option.value) { return; }
                                var matches = option.text.toLowerCase().indexOf(query) !== -1;
                                option.hidden = !matches;
                                option.disabled = !matches;
                                if (matches && !firstMatch) { firstMatch = option; }
                            });
                            select.value = firstMatch ? firstMatch.value : '';
                        });
                    })();
                    </script>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="ssa-card">
            <div class="ssa-card-header">
                <div>
                    <h2>Lista participanților — <?= (int) $year ?></h2>
                    <p class="ssa-card-subtitle">Răspunsurile înregistrate, starea notificărilor și paginarea.</p>
                </div>
                <span class="ssa-card-icon"><?= ssa_icon('chart') ?></span>
            </div>

            <?php
            $perPage = 20;
            $participantsPage = EventService::participantsPage((int) $event['ID'], $page, $perPage);
            $page = $participantsPage['page'];
            $participants = $participantsPage['rows'];
            ?>
            <?php if ($participants === []): ?>
                <div class="ssa-empty">Niciun utilizator nu a răspuns încă.</div>
            <?php else: ?>
                <div class="ssa-table-wrap">
                    <table class="ssa-table ssa-participants-table">
                        <thead>
                        <tr>
                            <th>Participant</th>
                            <th>Vot</th>
                            <th>Actualizat</th>
                            <th>Notificare</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($participants as $participant): ?>
                            <?php
                            $user = Notifier::user((int) $participant['USER_ID']);
                            $displayName = Notifier::userName($user);
                            $email = trim((string) ($user['EMAIL'] ?? ''));
                            ?>
                            <tr>
                                <td>
                                    <div class="ssa-person">
                                        <span class="ssa-avatar"><?= ssa_h(ssa_initials($displayName)) ?></span>
                                        <div>
                                            <div class="ssa-person-name"><?= ssa_h($displayName) ?></div>
                                            <div class="ssa-person-email"><?= ssa_h($email !== '' ? $email : '#'.(int) $participant['USER_ID']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($isDrawn): ?>
                                        <?php if ((string) $participant['PARTICIPATES'] === 'Y'): ?>
                                            <span class="ssa-badge open">Participă</span>
                                        <?php else: ?>
                                            <span class="ssa-badge insufficient">Nu participă</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <form method="post" class="ssa-inline-form">
                                            <?= bitrix_sessid_post() ?>
                                            <input type="hidden" name="ss_action" value="set_participant">
                                            <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                                            <input type="hidden" name="USER_ID" value="<?= (int) $participant['USER_ID'] ?>">
                                            <select name="PARTICIPATES">
                                                <option value="Y" <?= (string) $participant['PARTICIPATES'] === 'Y' ? 'selected' : '' ?>>Participă</option>
                                                <option value="N" <?= (string) $participant['PARTICIPATES'] === 'N' ? 'selected' : '' ?>>Nu participă</option>
                                            </select>
                                            <button class="ssa-btn sm" type="submit">Salvează</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <td><?= ssa_h(ssa_datetime((string) $participant['UPDATED_AT'])) ?></td>
                                <td><?= (string) $participant['EVENT_NOTIFIED'] === 'Y' ? '<span class="ssa-badge open">trimisă</span>' : '<span class="ssa-badge closed">în așteptare</span>' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($participantsPage['pages'], $page + 2);
                ?>
                <div class="ssa-pagination">
                    <div class="ssa-pagination-info">
                        Afișate <b><?= (int) $participantsPage['from'] ?>–<?= (int) $participantsPage['to'] ?></b>
                        din <b><?= (int) $participantsPage['total'] ?></b> · <?= (int) $perPage ?> pe pagină
                    </div>
                    <?php if ($participantsPage['pages'] > 1): ?>
                        <div class="ssa-pagination-links">
                            <?php if ($page > 1): ?>
                                <a class="ssa-page-btn" href="<?= ssa_h(ssa_url('participants', $year).'&page='.($page - 1)) ?>" aria-label="Pagina anterioară">‹</a>
                            <?php endif; ?>
                            <?php if ($startPage > 1): ?>
                                <a class="ssa-page-btn" href="<?= ssa_h(ssa_url('participants', $year).'&page=1') ?>">1</a>
                                <?php if ($startPage > 2): ?><span class="ssa-page-ellipsis">…</span><?php endif; ?>
                            <?php endif; ?>
                            <?php for ($pageNumber = $startPage; $pageNumber <= $endPage; $pageNumber++): ?>
                                <a class="ssa-page-btn <?= $pageNumber === $page ? 'active' : '' ?>" href="<?= ssa_h(ssa_url('participants', $year).'&page='.$pageNumber) ?>"><?= (int) $pageNumber ?></a>
                            <?php endfor; ?>
                            <?php if ($endPage < $participantsPage['pages']): ?>
                                <?php if ($endPage < $participantsPage['pages'] - 1): ?><span class="ssa-page-ellipsis">…</span><?php endif; ?>
                                <a class="ssa-page-btn" href="<?= ssa_h(ssa_url('participants', $year).'&page='.$participantsPage['pages']) ?>"><?= (int) $participantsPage['pages'] ?></a>
                            <?php endif; ?>
                            <?php if ($page < $participantsPage['pages']): ?>
                                <a class="ssa-page-btn" href="<?= ssa_h(ssa_url('participants', $year).'&page='.($page + 1)) ?>" aria-label="Pagina următoare">›</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    </div>
<?php endif; ?>
</div>
