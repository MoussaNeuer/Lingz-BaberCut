<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
setSecurityHeaders();
$pdo = getDB();
$totalBooked = (int)($pdo->query("SELECT SUM(current_reservations) FROM daily_slots")->fetchColumn() ?? 0);
$slots = $pdo->query("SELECT * FROM daily_slots ORDER BY day_date")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="description" content="Lingz Barber Cut — Réservez votre coupe à Keur Massar, Dakar. En moins de 30 secondes.">
  <meta name="theme-color" content="#080808">
  <title>Lingz Barber Cut — Réservation en ligne · Keur Massar, Dakar</title>
  <link rel="manifest" href="pwa/manifest.json">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
  <style>
    :root {
      --gold: #C9913A;
      --gold-light: #E8C06A;
      --gold-dark: #8B6020;
      --bg: #080808;
      --bg-card: #101010;
      --bg-raised: #161616;
      --bg-border: #212121;
      --text: #F0EDE8;
      --text-muted: #6A6560;
      --text-secondary: #A8A29C;
      --white: #fff;
      --danger: #C0392B;
      --success: #27AE60;
      --warning: #E6920A;
      --vip: #B8860B;
      --radius: 14px;
      --radius-sm: 8px;
      --radius-lg: 22px;
      --shadow: 0 8px 40px rgba(0, 0, 0, .6);
      --shadow-gold: 0 4px 32px rgba(201, 145, 58, .22);
      --transition: all .28s cubic-bezier(.4, 0, .2, 1);
      --font-display: 'Cormorant Garamond', serif;
      --font-ui: 'Syne', sans-serif;
      --font-body: 'DM Sans', sans-serif
    }

    *,
    *::before,
    *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0
    }

    html {
      font-size: 16px;
      scroll-behavior: smooth;
      -webkit-text-size-adjust: 100%
    }

    body {
      font-family: var(--font-body);
      background: var(--bg);
      color: var(--text);
      min-height: 100vh;
      line-height: 1.6;
      overflow-x: hidden
    }

    body::after {
      content: '';
      position: fixed;
      inset: 0;
      background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='.03'/%3E%3C/svg%3E");
      pointer-events: none;
      z-index: 9999
    }

    /* HEADER */
    .site-header {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 200;
      height: 64px;
      padding: 0 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: rgba(8, 8, 8, .92);
      backdrop-filter: blur(20px);
      -webkit-backdrop-filter: blur(20px);
      border-bottom: 1px solid var(--bg-border);
      transition: box-shadow .3s
    }

    .logo {
      display: flex;
      align-items: center;
      gap: 11px;
      text-decoration: none
    }

    .logo-mark {
      width: 38px;
      height: 38px;
      background: linear-gradient(145deg, var(--gold-dark), var(--gold), var(--gold-light));
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 18px;
      box-shadow: 0 2px 12px rgba(201, 145, 58, .35);
      flex-shrink: 0
    }

    .logo-name {
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: 1.05rem;
      color: var(--text);
      letter-spacing: -.03em;
      line-height: 1.1
    }

    .logo-name span {
      color: var(--gold)
    }

    .logo-sub {
      font-family: var(--font-ui);
      font-size: .58rem;
      font-weight: 600;
      letter-spacing: .18em;
      color: var(--text-muted);
      text-transform: uppercase
    }

    .header-cta {
      display: flex;
      align-items: center;
      gap: 10px
    }

    .header-phone {
      font-family: var(--font-ui);
      font-size: .75rem;
      font-weight: 700;
      color: var(--text-muted);
      text-decoration: none;
      display: none;
      transition: var(--transition)
    }

    @media(min-width:500px) {
      .header-phone {
        display: block
      }
    }

    .header-phone:hover {
      color: var(--gold)
    }

    .btn-header {
      background: var(--gold);
      color: #000;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .75rem;
      letter-spacing: .06em;
      text-transform: uppercase;
      padding: 9px 16px;
      border-radius: 9px;
      text-decoration: none;
      white-space: nowrap;
      transition: var(--transition)
    }

    .btn-header:hover {
      background: var(--gold-light)
    }

    /* HERO */
    .hero {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 100px 24px 60px;
      text-align: center;
      position: relative;
      overflow: hidden
    }

    .hero-bg {
      position: absolute;
      inset: 0;
      z-index: 0;
      overflow: hidden
    }

    .hero-glow {
      position: absolute;
      top: -20%;
      left: 50%;
      transform: translateX(-50%);
      width: min(720px, 150vw);
      height: min(720px, 150vw);
      background: radial-gradient(ellipse, rgba(201, 145, 58, .1) 0%, rgba(201, 145, 58, .03) 45%, transparent 70%);
      pointer-events: none
    }

    .hero-grid {
      position: absolute;
      inset: 0;
      background-image: repeating-linear-gradient(0deg, transparent, transparent 59px, rgba(201, 145, 58, .04) 59px, rgba(201, 145, 58, .04) 60px), repeating-linear-gradient(90deg, transparent, transparent 59px, rgba(201, 145, 58, .04) 59px, rgba(201, 145, 58, .04) 60px);
      pointer-events: none
    }

    .hero-content {
      position: relative;
      z-index: 1;
      max-width: 560px
    }

    .hero-eyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-family: var(--font-ui);
      font-size: .64rem;
      font-weight: 700;
      letter-spacing: .2em;
      color: var(--gold);
      text-transform: uppercase;
      margin-bottom: 20px;
      padding: 6px 14px;
      border: 1px solid rgba(201, 145, 58, .3);
      border-radius: 20px;
      background: rgba(201, 145, 58, .06)
    }

    .hero-title {
      font-family: var(--font-display);
      font-size: clamp(3rem, 10vw, 5.6rem);
      font-weight: 300;
      color: var(--white);
      line-height: 1.05;
      margin-bottom: 14px;
      letter-spacing: -.02em;
      animation: heroIn .9s cubic-bezier(.22, 1, .36, 1) both
    }

    .hero-title em {
      font-style: italic;
      color: var(--gold)
    }

    @keyframes heroIn {
      from {
        opacity: 0;
        transform: translateY(30px)
      }

      to {
        opacity: 1;
        transform: none
      }
    }

    .hero-tagline {
      font-size: clamp(.92rem, 2.5vw, 1.08rem);
      color: var(--text-secondary);
      font-weight: 300;
      margin-bottom: 20px;
      line-height: 1.55;
      animation: heroIn .9s .15s cubic-bezier(.22, 1, .36, 1) both
    }

    .hero-badges {
      display: flex;
      justify-content: center;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 32px;
      animation: heroIn .9s .25s cubic-bezier(.22, 1, .36, 1) both
    }

    .hero-badge {
      font-family: var(--font-ui);
      font-size: .63rem;
      font-weight: 700;
      letter-spacing: .1em;
      color: var(--text-muted);
      text-transform: uppercase;
      padding: 5px 12px;
      border: 1px solid var(--bg-border);
      border-radius: 20px
    }

    .hero-cta {
      display: flex;
      flex-direction: column;
      gap: 11px;
      width: 100%;
      max-width: 340px;
      margin: 0 auto 40px;
      animation: heroIn .9s .35s cubic-bezier(.22, 1, .36, 1) both
    }

    /* BUTTONS */
    .btn-primary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 10px;
      width: 100%;
      padding: 17px 28px;
      background: linear-gradient(135deg, var(--gold-dark), var(--gold), var(--gold-light));
      color: #000;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .88rem;
      letter-spacing: .07em;
      text-transform: uppercase;
      text-decoration: none;
      border-radius: var(--radius);
      border: none;
      cursor: pointer;
      box-shadow: var(--shadow-gold);
      transition: var(--transition);
      position: relative;
      overflow: hidden
    }

    .btn-primary::after {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .2), transparent);
      transition: left .5s ease
    }

    .btn-primary:hover::after {
      left: 100%
    }

    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 10px 40px rgba(201, 145, 58, .45)
    }

    .btn-primary:disabled {
      opacity: .6;
      transform: none;
      pointer-events: none
    }

    .btn-secondary {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      width: 100%;
      padding: 15px 28px;
      background: transparent;
      color: var(--text-secondary);
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .82rem;
      letter-spacing: .06em;
      text-transform: uppercase;
      text-decoration: none;
      border-radius: var(--radius);
      border: 1px solid var(--bg-border);
      cursor: pointer;
      transition: var(--transition)
    }

    .btn-secondary:hover {
      border-color: var(--gold);
      color: var(--gold)
    }

    .hero-stats {
      display: flex;
      justify-content: center;
      animation: heroIn .9s .45s cubic-bezier(.22, 1, .36, 1) both
    }

    .hero-stat {
      padding: 0 24px;
      text-align: center;
      border-right: 1px solid var(--bg-border)
    }

    .hero-stat:last-child {
      border-right: none
    }

    .hero-stat-num {
      display: block;
      font-family: var(--font-display);
      font-size: 2.2rem;
      font-weight: 600;
      color: var(--gold);
      line-height: 1;
      margin-bottom: 4px
    }

    .hero-stat-lbl {
      font-family: var(--font-ui);
      font-size: .58rem;
      font-weight: 700;
      letter-spacing: .14em;
      color: var(--text-muted);
      text-transform: uppercase
    }

    /* SECTION */
    .section {
      padding: 56px 20px
    }

    .section-inner {
      max-width: 600px;
      margin: 0 auto
    }

    .section-alt {
      background: var(--bg-raised)
    }

    .sep {
      height: 1px;
      background: linear-gradient(90deg, transparent, var(--bg-border), transparent);
      margin: 0 20px
    }

    .section-eyebrow {
      font-family: var(--font-ui);
      font-size: .63rem;
      font-weight: 700;
      letter-spacing: .22em;
      color: var(--gold);
      text-transform: uppercase;
      margin-bottom: 10px
    }

    .section-title {
      font-family: var(--font-display);
      font-size: clamp(1.8rem, 5vw, 2.5rem);
      font-weight: 400;
      color: var(--white);
      margin-bottom: 6px;
      line-height: 1.1
    }

    .section-title em {
      font-style: italic;
      color: var(--gold)
    }

    .divider {
      width: 36px;
      height: 2px;
      background: linear-gradient(90deg, var(--gold), var(--gold-light));
      border-radius: 2px;
      margin: 12px 0 28px
    }

    /* REVEAL */
    .reveal {
      opacity: 0;
      transform: translateY(22px);
      transition: opacity .65s ease, transform .65s cubic-bezier(.22, 1, .36, 1)
    }

    .reveal.visible {
      opacity: 1;
      transform: none
    }

    /* SERVICE CARDS */
    .services-grid {
      display: grid;
      gap: 14px
    }

    .service-card {
      background: var(--bg-card);
      border: 1px solid var(--bg-border);
      border-radius: var(--radius-lg);
      overflow: hidden;
      transition: var(--transition);
      display: flex;
      flex-direction: column
    }

    .service-card:hover {
      border-color: rgba(201, 145, 58, .4);
      transform: translateY(-3px);
      box-shadow: 0 12px 40px rgba(0, 0, 0, .5), 0 0 0 1px rgba(201, 145, 58, .1)
    }

    .sc-head {
      padding: 22px 22px 0;
      display: flex;
      align-items: center;
      justify-content: space-between
    }

    .sc-icon {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.6rem;
      background: rgba(201, 145, 58, .1);
      flex-shrink: 0
    }

    .sc-cat {
      font-family: var(--font-ui);
      font-size: .58rem;
      font-weight: 700;
      letter-spacing: .15em;
      text-transform: uppercase;
      color: var(--text-muted)
    }

    .sc-body {
      padding: 16px 22px 18px;
      flex: 1
    }

    .sc-name {
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .98rem;
      color: var(--white);
      margin-bottom: 12px
    }

    .sc-items {
      list-style: none
    }

    .sc-item {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 9px 0;
      border-bottom: 1px solid var(--bg-border)
    }

    .sc-item:last-child {
      border-bottom: none
    }

    .sc-item-name {
      font-size: .86rem;
      font-family: var(--font-ui);
      font-weight: 600;
      color: var(--text-secondary)
    }

    .sc-item-price {
      font-family: var(--font-display);
      font-size: 1.12rem;
      font-weight: 600;
      color: var(--gold)
    }

    .sc-foot {
      padding: 0 22px 20px
    }

    .btn-book {
      display: block;
      width: 100%;
      padding: 12px;
      background: rgba(201, 145, 58, .09);
      border: 1px solid rgba(201, 145, 58, .22);
      border-radius: 10px;
      color: var(--gold);
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .78rem;
      letter-spacing: .06em;
      text-transform: uppercase;
      text-decoration: none;
      text-align: center;
      transition: var(--transition)
    }

    .btn-book:hover {
      background: var(--gold);
      color: #000
    }

    .sc-vip {
      border-color: rgba(184, 134, 11, .3);
      background: linear-gradient(145deg, rgba(184, 134, 11, .07), var(--bg-card))
    }

    .sc-vip:hover {
      border-color: var(--vip)
    }

    .vip-chip {
      background: linear-gradient(135deg, var(--vip), #FFD700);
      color: #000;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .58rem;
      letter-spacing: .15em;
      padding: 4px 10px;
      border-radius: 20px;
      text-transform: uppercase
    }

    /* AVAILABILITY */
    .day-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 15px 0;
      border-bottom: 1px solid var(--bg-border);
      transition: padding-left .2s
    }

    .day-row:last-child {
      border-bottom: none
    }

    .day-row:hover {
      padding-left: 6px
    }

    .day-name {
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .9rem;
      color: var(--text)
    }

    .day-slots {
      font-size: .74rem;
      color: var(--text-muted);
      margin-top: 2px
    }

    .day-badge {
      font-family: var(--font-ui);
      font-size: .63rem;
      font-weight: 700;
      letter-spacing: .1em;
      padding: 5px 12px;
      border-radius: 20px;
      text-transform: uppercase;
      white-space: nowrap
    }

    .badge-available {
      background: rgba(39, 174, 96, .13);
      color: #2ECC71
    }

    .badge-low {
      background: rgba(230, 146, 10, .13);
      color: var(--warning)
    }

    .badge-full {
      background: rgba(192, 57, 43, .13);
      color: #E74C3C
    }

    .badge-closed {
      background: rgba(106, 101, 96, .13);
      color: var(--text-muted)
    }

    /* STEPS */
    .steps {
      display: flex;
      flex-direction: column
    }

    .step-row {
      display: flex;
      gap: 18px;
      padding: 20px 0;
      border-bottom: 1px solid var(--bg-border)
    }

    .step-row:last-child {
      border-bottom: none
    }

    .step-num {
      width: 34px;
      height: 34px;
      background: linear-gradient(135deg, var(--gold-dark), var(--gold));
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .78rem;
      color: #000;
      flex-shrink: 0
    }

    .step-title {
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .9rem;
      color: var(--text);
      margin-bottom: 3px
    }

    .step-desc {
      font-size: .78rem;
      color: var(--text-muted)
    }

    /* ABOUT */
    .about-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px
    }

    .about-card {
      background: var(--bg-card);
      border: 1px solid var(--bg-border);
      border-radius: var(--radius);
      padding: 18px
    }

    .about-card-lbl {
      font-family: var(--font-ui);
      font-size: .58rem;
      font-weight: 700;
      letter-spacing: .18em;
      color: var(--gold);
      text-transform: uppercase;
      margin-bottom: 10px
    }

    .about-card-body {
      font-size: .84rem;
      color: var(--text-secondary);
      line-height: 1.6
    }

    .about-card-body a {
      color: var(--gold);
      text-decoration: none
    }

    .hour-row {
      display: flex;
      justify-content: space-between;
      padding: 5px 0;
      border-bottom: 1px solid var(--bg-border);
      font-size: .82rem
    }

    .hour-row:last-child {
      border-bottom: none
    }

    .hour-day {
      color: var(--text-secondary);
      font-family: var(--font-ui);
      font-weight: 600
    }

    .hour-time {
      color: var(--gold);
      font-weight: 700;
      font-family: var(--font-ui);
      font-size: .78rem
    }

    /* MAP */
    .map-wrap {
      border-radius: var(--radius-lg);
      overflow: hidden;
      border: 1px solid var(--bg-border);
      margin-bottom: 14px
    }

    .map-wrap iframe {
      display: block;
      width: 100%
    }

    .btn-directions {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      width: 100%;
      padding: 14px;
      background: var(--bg-card);
      border: 1px solid var(--bg-border);
      border-radius: var(--radius);
      color: var(--text);
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .8rem;
      letter-spacing: .06em;
      text-transform: uppercase;
      text-decoration: none;
      transition: var(--transition)
    }

    .btn-directions:hover {
      border-color: var(--gold);
      color: var(--gold)
    }

    /* FOOTER */
    footer {
      background: var(--bg-card);
      border-top: 1px solid var(--bg-border);
      padding: 40px 20px
    }

    .foot-inner {
      max-width: 600px;
      margin: 0 auto
    }

    .foot-logo {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
      margin-bottom: 22px
    }

    .foot-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 22px;
      margin-bottom: 28px
    }

    .foot-col-ttl {
      font-family: var(--font-ui);
      font-size: .58rem;
      font-weight: 700;
      letter-spacing: .18em;
      color: var(--gold);
      text-transform: uppercase;
      margin-bottom: 10px
    }

    .foot-col-body {
      font-size: .8rem;
      color: var(--text-muted);
      line-height: 1.75
    }

    .foot-col-body a {
      color: var(--text-secondary);
      text-decoration: none;
      display: block;
      transition: var(--transition)
    }

    .foot-col-body a:hover {
      color: var(--gold)
    }

    .foot-bottom {
      border-top: 1px solid var(--bg-border);
      padding-top: 18px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 10px
    }

    .foot-copy {
      font-size: .7rem;
      color: var(--text-muted)
    }

    .foot-wa {
      display: flex;
      align-items: center;
      gap: 6px;
      background: rgba(37, 211, 102, .1);
      border: 1px solid rgba(37, 211, 102, .22);
      color: #25D366;
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .7rem;
      letter-spacing: .06em;
      text-transform: uppercase;
      padding: 8px 14px;
      border-radius: 8px;
      text-decoration: none;
      transition: var(--transition)
    }

    .foot-wa:hover {
      background: #25D366;
      color: #fff
    }

    /* WA FLOAT */
    .wa-float {
      position: fixed;
      bottom: 24px;
      right: 20px;
      z-index: 500;
      display: flex;
      align-items: center;
      gap: 8px
    }

    .wa-float-lbl {
      background: var(--bg-card);
      border: 1px solid var(--bg-border);
      color: var(--text-secondary);
      font-family: var(--font-ui);
      font-weight: 700;
      font-size: .7rem;
      padding: 8px 12px;
      border-radius: 20px;
      white-space: nowrap;
      box-shadow: var(--shadow);
      display: none
    }

    @media(min-width:400px) {
      .wa-float-lbl {
        display: block
      }
    }

    .wa-float-btn {
      width: 56px;
      height: 56px;
      background: linear-gradient(135deg, #1A8C3E, #25D366);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      text-decoration: none;
      box-shadow: 0 4px 20px rgba(37, 211, 102, .4);
      transition: var(--transition);
      animation: waPulse 3s ease-in-out infinite
    }

    .wa-float-btn:hover {
      transform: scale(1.1);
      box-shadow: 0 8px 32px rgba(37, 211, 102, .5);
      animation: none
    }

    @keyframes waPulse {

      0%,
      100% {
        box-shadow: 0 4px 20px rgba(37, 211, 102, .4)
      }

      50% {
        box-shadow: 0 4px 32px rgba(37, 211, 102, .7), 0 0 0 8px rgba(37, 211, 102, .1)
      }
    }

    .wa-svg {
      width: 27px;
      height: 27px;
      fill: white
    }

    /* PWA */
    #pwa-banner {
      display: none;
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: var(--bg-card);
      border-top: 1px solid var(--bg-border);
      padding: 14px 20px;
      align-items: center;
      justify-content: space-between;
      z-index: 300;
      gap: 12px
    }

    .pwa-btn {
      background: var(--gold);
      color: #000;
      font-family: var(--font-ui);
      font-weight: 800;
      font-size: .76rem;
      letter-spacing: .06em;
      text-transform: uppercase;
      padding: 10px 18px;
      border-radius: 8px;
      border: none;
      cursor: pointer;
      flex-shrink: 0;
      transition: var(--transition)
    }

    .pwa-btn:hover {
      background: var(--gold-light)
    }
  </style>
</head>

<body>

  <!-- HEADER -->
  <header class="site-header" id="site-header">
    <a href="index.php" class="logo">
      <div class="logo-mark">✂️</div>
      <div>
        <div class="logo-name">Lingz <span>Barber Cut</span></div>
        <div class="logo-sub">Keur Massar · Dakar</div>
      </div>
    </a>
    <div class="header-cta">
      <a href="tel:+221788311430" class="header-phone">+221 78 831 14 30</a>
    </div>
  </header>

  <!-- PWA BANNER -->
  <div id="pwa-banner">
    <span style="font-size:.84rem;font-family:var(--font-ui);font-weight:600;color:var(--text)">📲 Installer l'application</span>
    <button class="pwa-btn" onclick="installPWA()">Installer</button>
  </div>

  <!-- ══ HERO ══════════════════════════════════════════════ -->
  <section class="hero">
    <div class="hero-bg">
      <div class="hero-glow"></div>
      <div class="hero-grid"></div>
    </div>
    <div class="hero-content">
      <div class="hero-eyebrow">
        <span>✦</span> Keur Massar, Cité Ainoumady, Dakar <span>✦</span>
      </div>
      <h1 class="hero-title">
        Réservez votre<br>coupe chez<br><em>Lingz Barber Cut</em>
      </h1>
      <p class="hero-tagline">Réservation rapide en moins de 30 secondes.<br>Votre ticket numérique — zéro attente.</p>
      <div class="hero-badges">
        <span class="hero-badge">✂ Coupes Premium</span>
        <span class="hero-badge">📍 Keur Massar</span>
        <span class="hero-badge">⚡ 30 secondes</span>
      </div>
      <div class="hero-cta">
        <a href="reservation.php" class="btn-primary">✂ Réserver maintenant</a>
        <a href="#services" class="btn-secondary">Voir les services &amp; tarifs ↓</a>
      </div>
      <div class="hero-stats">
        <div class="hero-stat">
          <span class="hero-stat-num"><?= $totalBooked ?>+</span>
          <span class="hero-stat-lbl">Réservations</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-num">30s</span>
          <span class="hero-stat-lbl">Réservation</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-num">100%</span>
          <span class="hero-stat-lbl">Digital</span>
        </div>
      </div>
    </div>
  </section>

  <div class="sep"></div>

  <!-- ══ SERVICES ══════════════════════════════════════════ -->
  <section class="section" id="services">
    <div class="section-inner">
      <p class="section-eyebrow reveal">Nos Prestations</p>
      <h2 class="section-title reveal">Services &amp; <em>Tarifs</em></h2>
      <div class="divider reveal"></div>
      <div class="services-grid">

        <div class="service-card reveal">
          <div class="sc-head">
            <div class="sc-icon">👦</div>
            <span class="sc-cat">Enfant — moins de 16 ans</span>
          </div>
          <div class="sc-body">
            <div class="sc-name">Coupes Enfant</div>
            <ul class="sc-items">
              <?php
              $s = $pdo->prepare("SELECT name, price FROM services WHERE category='child' AND is_active=1 ORDER BY sort_order");
              $s->execute();
              foreach ($s->fetchAll() as $sv): ?>
                <li class="sc-item">
                  <span class="sc-item-name"><?= clean($sv['name']) ?></span>
                  <span class="sc-item-price"><?= formatPrice($sv['price']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="sc-foot"><a href="reservation.php" class="btn-book">Réserver →</a></div>
        </div>

        <div class="service-card reveal">
          <div class="sc-head">
            <div class="sc-icon">🧔</div>
            <span class="sc-cat">Adulte — 16 ans et plus</span>
          </div>
          <div class="sc-body">
            <div class="sc-name">Coupes Adulte</div>
            <ul class="sc-items">
              <?php
              $s = $pdo->prepare("SELECT name, price FROM services WHERE category='adult' AND is_active=1 ORDER BY sort_order");
              $s->execute();
              foreach ($s->fetchAll() as $sv): ?>
                <li class="sc-item">
                  <span class="sc-item-name"><?= clean($sv['name']) ?></span>
                  <span class="sc-item-price"><?= formatPrice($sv['price']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="sc-foot"><a href="reservation.php" class="btn-book">Réserver →</a></div>
        </div>

        <div class="service-card sc-vip reveal">
          <div class="sc-head">
            <div class="sc-icon" style="background:rgba(184,134,11,.14)">👑</div>
            <span class="vip-chip">Premium</span>
          </div>
          <div class="sc-body">
            <div class="sc-name" style="color:var(--gold)">Accès VIP Prioritaire</div>
            <ul class="sc-items">
              <li class="sc-item">
                <span class="sc-item-name">Accès direct &amp; prioritaire</span>
                <span class="sc-item-price" style="font-size:1.35rem">5 000 FCFA</span>
              </li>
            </ul>
            <p style="font-size:.76rem;color:var(--text-muted);margin-top:10px">✓ Zéro attente &nbsp;·&nbsp; ✓ Priorité absolue &nbsp;·&nbsp; ✓ Accès direct</p>
          </div>
          <div class="sc-foot"><a href="reservation.php" class="btn-book" style="background:rgba(184,134,11,.12);border-color:rgba(184,134,11,.3);color:var(--vip)">Réserver VIP →</a></div>
        </div>

      </div>
    </div>
  </section>

  <div class="sep"></div>

  <!-- ══ DISPONIBILITÉS ════════════════════════════════════ -->
  <section class="section section-alt" id="disponibilites">
    <div class="section-inner">
      <p class="section-eyebrow reveal">Calendrier</p>
      <h2 class="section-title reveal">Disponibilités</h2>
      <div class="divider reveal"></div>
      <div class="reveal">
        <?php foreach ($slots as $slot):
          $rem  = $slot['max_reservations'] - $slot['current_reservations'];
          $full = $rem <= 0 || $slot['is_closed'];
          $low  = !$full && $rem <= 10;
        ?>
          <div class="day-row">
            <div>
              <div class="day-name"><?= clean($slot['day_label']) ?></div>
              <div class="day-slots">
                <?= $slot['is_closed'] ? 'Fermé' : ($full ? 'Complet' : "{$rem} place" . ($rem > 1 ? 's' : '') . " restante" . ($rem > 1 ? 's' : '')) ?>
              </div>
            </div>
            <span class="day-badge <?= $slot['is_closed'] ? 'badge-closed' : ($full ? 'badge-full' : ($low ? 'badge-low' : 'badge-available')) ?>">
              <?= $slot['is_closed'] ? 'Fermé' : ($full ? 'Complet' : ($low ? 'Dernières places' : 'Disponible')) ?>
            </span>
          </div>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:24px" class="reveal">
        <a href="reservation.php" class="btn-primary">✂ Réserver ma place</a>
      </div>
    </div>
  </section>

  <div class="sep"></div>

  <!-- ══ COMMENT ÇA MARCHE ═════════════════════════════════ -->
  <section class="section" id="comment">
    <div class="section-inner">
      <p class="section-eyebrow reveal">Simple &amp; Rapide</p>
      <h2 class="section-title reveal">Comment ça <em>marche ?</em></h2>
      <div class="divider reveal"></div>
      <div class="steps reveal">
        <?php foreach (
          [
            ['1', 'Choisissez votre service', 'Enfant, Adulte ou accès VIP prioritaire'],
            ['2', 'Sélectionnez une date', 'Parmi les jours disponibles du calendrier'],
            ['3', 'Entrez vos coordonnées', 'Votre nom complet et numéro WhatsApp'],
            ['4', 'Recevez votre ticket', 'Ticket numérique à présenter au salon'],
          ] as [$n, $t, $d]
        ): ?>
          <div class="step-row">
            <div class="step-num"><?= $n ?></div>
            <div>
              <div class="step-title"><?= $t ?></div>
              <div class="step-desc"><?= $d ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:24px" class="reveal">
        <a href="reservation.php" class="btn-primary">Commencer ma réservation →</a>
      </div>
    </div>
  </section>

  <div class="sep"></div>

  <!-- ══ À PROPOS ══════════════════════════════════════════ -->
  <section class="section section-alt" id="apropos">
    <div class="section-inner">
      <p class="section-eyebrow reveal">Le Salon</p>
      <h2 class="section-title reveal">À propos de <em>Lingz Barber Cut</em></h2>
      <div class="divider reveal"></div>
      <div class="about-grid reveal">
        <div class="about-card" style="grid-column:1/-1">
          <div class="about-card-lbl">🏠 Notre Histoire</div>
          <div class="about-card-body">
            Lingz Barber Cut est votre barbershop de référence à Keur Massar, Dakar.
            Nous offrons des coupes de qualité premium dans un cadre moderne et professionnel,
            avec un système de réservation digitale pour votre confort.
          </div>
        </div>
        <div class="about-card">
          <div class="about-card-lbl">🕐 Horaires</div>
          <div class="about-card-body">
            <div class="hour-row"><span class="hour-day">Lun – Sam</span><span class="hour-time">10h – 21h</span></div>
            <div class="hour-row"><span class="hour-day">Dimanche</span><span style="color:var(--text-muted);font-size:.78rem">Fermé</span></div>
          </div>
        </div>
        <div class="about-card">
          <div class="about-card-lbl">📞 Contact</div>
          <div class="about-card-body">
            <a href="tel:+221788311430">+221 78 831 14 30</a>
            <a href="https://wa.me/221788311430" target="_blank" style="margin-top:4px">WhatsApp →</a>
          </div>
        </div>
        <div class="about-card" style="grid-column:1/-1">
          <div class="about-card-lbl">📍 Adresse</div>
          <div class="about-card-body">Keur Massar, Cité Ainoumady, Dakar, Sénégal</div>
        </div>
      </div>
    </div>
  </section>

  <div class="sep"></div>

  <!-- ══ LOCALISATION ══════════════════════════════════════ -->
  <section class="section" id="localisation">
    <div class="section-inner">
      <p class="section-eyebrow reveal">Nous trouver</p>
      <h2 class="section-title reveal">Notre <em>Localisation</em></h2>
      <div class="divider reveal"></div>
      <div class="reveal">
        <div class="map-wrap">
          <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3857.975421957361!2d-17.314774528684918!3d14.770414585736287!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xec10a93193dfcbd%3A0xb4666f8a63ef72a!2sTerrain%20Sonacos!5e0!3m2!1sfr!2ssn!4v1773680861095!5m2!1sfr!2ssn" 
            width="600" 
            height="450" 
            style="border:0;" 
            allowfullscreen="" 
            loading="lazy" 
            referrerpolicy="no-referrer-when-downgrade">
          </iframe>
        </div>
        <a href="https://maps.app.goo.gl/Wd8WcA64bT8abHnw5" target="_blank" rel="noopener" class="btn-directions">
          🗺 Voir l'itinéraire sur Google Maps
        </a>
      </div>
    </div>
  </section>

  <!-- ══ FOOTER ════════════════════════════════════════════ -->
  <footer>
    <div class="foot-inner">
      <a href="index.php" class="foot-logo">
        <div class="logo-mark">✂️</div>
        <div>
          <div class="logo-name">Lingz <span>Barber Cut</span></div>
          <div class="logo-sub">Keur Massar · Dakar</div>
        </div>
      </a>
      <div class="foot-grid">
        <div>
          <div class="foot-col-ttl">Adresse</div>
          <div class="foot-col-body">Keur Massar, Cité Ainoumady<br>Dakar, Sénégal</div>
        </div>
        <div>
          <div class="foot-col-ttl">Contact</div>
          <div class="foot-col-body">
            <a href="tel:+221788311430">+221 78 831 14 30</a>
            <a href="https://wa.me/221788311430" target="_blank">WhatsApp</a>
          </div>
        </div>
        <div>
          <div class="foot-col-ttl">Horaires</div>
          <div class="foot-col-body">Lun – Sam : 10h – 00h<br><span style="color:var(--text-muted)">Dimanche : 12h – 22h</span></div>
        </div>
        <div>
          <div class="foot-col-ttl">Réservation</div>
          <div class="foot-col-body">
            <a href="reservation.php">Réserver en ligne</a>
            <a href="#services">Voir les tarifs</a>
          </div>
        </div>
      </div>
      <div class="foot-bottom">
        <span class="foot-copy">© 2026 Lingz Barber Cut · Keur Massar, Dakar</span>
        <a href="https://wa.me/221788311430" target="_blank" rel="noopener" class="foot-wa">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor">
            <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
          </svg>
          WhatsApp
        </a>
      </div>
    </div>
  </footer>

  <!-- WHATSAPP FLOAT -->
  <div class="wa-float">
    <span class="wa-float-lbl">Nous contacter</span>
    <a href="https://wa.me/221788311430" target="_blank" rel="noopener" class="wa-float-btn" aria-label="WhatsApp">
      <svg class="wa-svg" viewBox="0 0 24 24">
        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
      </svg>
    </a>
  </div>

  <script>
    // Scroll reveals
    const reveals = document.querySelectorAll('.reveal');
    const io = new IntersectionObserver(entries => {
      entries.forEach((e, i) => {
        if (e.isIntersecting) {
          setTimeout(() => e.target.classList.add('visible'), i * 60);
          io.unobserve(e.target);
        }
      });
    }, {
      threshold: .1
    });
    reveals.forEach(el => io.observe(el));

    // Header shadow on scroll
    window.addEventListener('scroll', () => {
      document.getElementById('site-header').style.boxShadow = window.scrollY > 20 ? '0 4px 24px rgba(0,0,0,.5)' : 'none';
    }, {
      passive: true
    });

    // PWA
    let deferredPrompt;
    window.addEventListener('beforeinstallprompt', e => {
      e.preventDefault();
      deferredPrompt = e;
      document.getElementById('pwa-banner').style.display = 'flex';
    });

    function installPWA() {
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(() => {
        deferredPrompt = null;
        document.getElementById('pwa-banner').style.display = 'none';
      });
    }
    if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('pwa/service-worker.js').catch(console.error));
  </script>
</body>

</html>