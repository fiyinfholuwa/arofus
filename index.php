<?php
declare(strict_types=1);

$whatsappUrl = 'https://chat.whatsapp.com/FVQrSZGox1B8kgRtraVYLS?s=cl&p=i&mlu=3';
$formValues = [
  'fname' => '',
  'lname' => '',
  'email' => '',
  'phone' => '',
  'age' => '',
  'location' => '',
  'mode' => '',
  'hear' => '',
  'expectation' => '',
];
$formErrors = [];
$modalState = null;

function e(string $value): string
{
  return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function db(): PDO
{
  $host = getenv('AROWFOS_DB_HOST') ?: '127.0.0.1';
  $configuredPort = getenv('AROWFOS_DB_PORT') ?: '';
  $ports = $configuredPort !== '' ? [$configuredPort] : ['8889', '3306'];
  $name = getenv('AROWFOS_DB_NAME') ?: 'arofus';
  $user = getenv('AROWFOS_DB_USER') ?: 'root';
  $pass = getenv('AROWFOS_DB_PASS') ?: 'root';
  if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
    throw new RuntimeException('Invalid database name.');
  }

  $options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ];
  $lastError = null;
  foreach ($ports as $port) {
    try {
      $server = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, $options);
      break;
    } catch (Throwable $exception) {
      $lastError = $exception;
    }
  }

  if (!isset($server)) {
    throw $lastError ?: new RuntimeException('Unable to connect to MySQL.');
  }

  $server->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

  $pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
    $user,
    $pass,
    $options
  );
  $pdo->exec(
    'CREATE TABLE IF NOT EXISTS registrations (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      first_name VARCHAR(80) NOT NULL,
      last_name VARCHAR(80) NOT NULL,
      email VARCHAR(160) NOT NULL,
      phone VARCHAR(40) NOT NULL,
      age_range VARCHAR(40) NOT NULL,
      city_state VARCHAR(160) NOT NULL,
      participation_mode VARCHAR(30) NOT NULL,
      heard_from VARCHAR(120) NULL,
      expectation TEXT NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      UNIQUE KEY unique_email (email),
      UNIQUE KEY unique_phone (phone)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
  );

  return $pdo;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  foreach ($formValues as $key => $_) {
    $formValues[$key] = trim((string)($_POST[$key] ?? ''));
  }

  if ($formValues['fname'] === '') $formErrors[] = 'First name is required.';
  if ($formValues['lname'] === '') $formErrors[] = 'Last name is required.';
  if (!filter_var($formValues['email'], FILTER_VALIDATE_EMAIL)) $formErrors[] = 'Please enter a valid email address.';
  if ($formValues['phone'] === '') $formErrors[] = 'Phone number is required.';
  if ($formValues['age'] === '') $formErrors[] = 'Please select your age range.';
  if ($formValues['location'] === '') $formErrors[] = 'City / State is required.';
  if (!in_array($formValues['mode'], ['Physical', 'Virtual'], true)) $formErrors[] = 'Please select a participation mode.';

  if (!$formErrors) {
    try {
      $pdo = db();
      $check = $pdo->prepare('SELECT id FROM registrations WHERE email = :email OR phone = :phone LIMIT 1');
      $check->execute([
        ':email' => $formValues['email'],
        ':phone' => $formValues['phone'],
      ]);

      if ($check->fetch()) {
        $modalState = 'duplicate';
      } else {
        $insert = $pdo->prepare(
          'INSERT INTO registrations
            (first_name, last_name, email, phone, age_range, city_state, participation_mode, heard_from, expectation)
           VALUES
            (:first_name, :last_name, :email, :phone, :age_range, :city_state, :participation_mode, :heard_from, :expectation)'
        );
        try {
          $insert->execute([
            ':first_name' => $formValues['fname'],
            ':last_name' => $formValues['lname'],
            ':email' => $formValues['email'],
            ':phone' => $formValues['phone'],
            ':age_range' => $formValues['age'],
            ':city_state' => $formValues['location'],
            ':participation_mode' => $formValues['mode'],
            ':heard_from' => $formValues['hear'] ?: null,
            ':expectation' => $formValues['expectation'] ?: null,
          ]);
          $modalState = 'success';
          $formValues = array_fill_keys(array_keys($formValues), '');
        } catch (PDOException $exception) {
          if ($exception->getCode() === '23000') {
            $modalState = 'duplicate';
          } else {
            throw $exception;
          }
        }
      }
    } catch (Throwable $exception) {
      $formErrors[] = 'We could not save your registration right now. Please confirm MySQL is running and try again.';
    }
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>AROWFOS – All Round Wholeness for Singles</title>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,600;1,400&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --red: #C1121F;
    --red-dark: #8F0D17;
    --red-soft: #FDE8EA;
    --navy: #071A33;
    --navy-2: #102A4C;
    --navy-3: #173F70;
    --ink: #172033;
    --muted: #5C6475;
    --rule: rgba(7,26,51,0.14);
    --white: #FCFDFF;
    --surface: #F4F7FB;
    --surface-2: #EEF3F9;
    --radius: 8px;
    --max: 1120px;
  }

  html { scroll-behavior: smooth; }

  body {
    font-family: 'Inter', sans-serif;
    background: var(--white);
    color: var(--ink);
    font-size: 16px;
    line-height: 1.7;
    overflow-x: hidden;
  }

  a, button, input, select, textarea { -webkit-tap-highlight-color: transparent; }

  /* ── HERO ── */
  .hero {
    background: var(--navy);
    color: #DCE8F8;
    padding: 72px 24px 56px;
    position: relative;
    overflow: hidden;
    min-height: 680px;
    display: flex;
    align-items: center;
  }

  .hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background:
      linear-gradient(135deg, rgba(193,18,31,0.18), transparent 42%),
      radial-gradient(ellipse 60% 45% at 78% 18%, rgba(193,18,31,0.28) 0%, transparent 72%),
      linear-gradient(180deg, rgba(255,255,255,0.05), transparent);
    pointer-events: none;
  }

  .hero-inner {
    width: min(100%, var(--max));
    margin: 0 auto;
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.75fr);
    gap: 56px;
    align-items: center;
    position: relative;
    z-index: 1;
  }

  .hero-copy { max-width: 680px; }

  .hero-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    font-family: 'Inter', sans-serif;
    font-size: 11px;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: #FFB3BA;
    margin-bottom: 20px;
  }

  .hero h1 {
    font-family: 'Cormorant Garamond', serif;
    font-size: clamp(2.4rem, 7vw, 4.2rem);
    font-weight: 600;
    line-height: 1.1;
    color: #fff;
    max-width: 680px;
    margin: 0 0 12px;
  }

  .hero-acronym {
    font-family: 'Cormorant Garamond', serif;
    font-size: clamp(1rem, 3vw, 1.3rem);
    font-style: italic;
    color: #FFB3BA;
    margin-bottom: 26px;
    letter-spacing: 0.04em;
  }

  .hero-rule {
    width: 72px;
    height: 1px;
    background: var(--red);
    margin: 0 0 28px;
  }

  .hero-meta {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    font-size: 12px;
    color: #DCE8F8;
    margin-bottom: 30px;
  }

  .hero-meta span {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 54px;
    padding: 12px;
    border: 1px solid rgba(255,255,255,0.14);
    border-radius: var(--radius);
    background: rgba(255,255,255,0.06);
    line-height: 1.35;
  }

  .hero-meta i {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: rgba(193,18,31,0.9);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 12px;
    flex-shrink: 0;
  }

  .pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: var(--red);
    color: #fff;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    padding: 6px 18px;
    border-radius: 100px;
    margin-bottom: 24px;
  }

  .hero-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 14px;
  }

  .hero-cta {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    background: var(--red);
    color: #fff;
    font-weight: 600;
    font-size: 15px;
    padding: 14px 36px;
    border-radius: var(--radius);
    text-decoration: none;
    letter-spacing: 0.04em;
    box-shadow: 0 14px 32px rgba(193,18,31,0.28);
    transition: transform 0.15s, background 0.15s;
  }
  .hero-cta:hover { background: var(--red-dark); transform: translateY(-1px); }

  .hero-pastor {
    margin-top: 28px;
    font-size: 13px;
    color: rgba(220,232,248,0.75);
  }
  .hero-pastor strong {
    display: block;
    font-family: 'Cormorant Garamond', serif;
    font-size: 18px;
    font-weight: 600;
    color: #fff;
    margin-top: 2px;
  }

  .hero-panel {
    background: rgba(255,255,255,0.96);
    color: var(--ink);
    border-radius: 14px;
    padding: 28px;
    box-shadow: 0 28px 80px rgba(0,0,0,0.28);
    border: 1px solid rgba(255,255,255,0.25);
  }

  .hero-panel-top {
    display: flex;
    gap: 14px;
    align-items: center;
    padding-bottom: 18px;
    border-bottom: 1px solid var(--rule);
    margin-bottom: 18px;
  }

  .hero-panel-icon,
  .section-icon,
  .card-icon {
    width: 46px;
    height: 46px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--red-soft);
    color: var(--red);
    flex-shrink: 0;
  }

  .hero-panel h3 {
    font-size: 12px;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: var(--red);
    margin-bottom: 2px;
  }

  .hero-panel strong {
    color: var(--navy);
    font-size: 18px;
    line-height: 1.25;
  }

  .panel-list {
    display: grid;
    gap: 14px;
    margin: 0 0 22px;
    list-style: none;
  }

  .panel-list li {
    display: grid;
    grid-template-columns: 32px 1fr;
    gap: 12px;
    align-items: start;
    color: var(--muted);
    font-size: 14px;
    line-height: 1.5;
  }

  .panel-list i {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--surface);
    color: var(--navy-3);
  }

  .panel-link {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    width: 100%;
    padding: 13px 16px;
    border-radius: var(--radius);
    background: var(--navy);
    color: #fff;
    text-decoration: none;
    font-weight: 700;
    font-size: 14px;
  }

  /* ── SECTIONS ── */
  section { padding: 86px 24px; }

  .container { max-width: var(--max); margin: 0 auto; }

  .section-label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 10px;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: var(--red);
    font-weight: 600;
    margin-bottom: 12px;
  }

  .section-title {
    font-family: 'Cormorant Garamond', serif;
    font-size: clamp(1.8rem, 4vw, 2.8rem);
    font-weight: 600;
    line-height: 1.2;
    color: var(--navy);
    margin-bottom: 20px;
  }

  .section-head {
    display: grid;
    grid-template-columns: 56px minmax(0, 1fr);
    gap: 18px;
    align-items: start;
    margin-bottom: 28px;
  }

  .section-head .section-title { margin-bottom: 10px; }

  .section-body {
    color: var(--muted);
    font-size: 16px;
    line-height: 1.8;
    max-width: 640px;
  }

  hr.gold-rule {
    border: none;
    border-top: 1px solid var(--rule);
    margin: 0;
  }

  /* ── ABOUT ── */
  .about {
    background: var(--surface);
    position: relative;
  }

  .about-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    gap: 46px;
    align-items: start;
  }

  .about blockquote {
    font-family: 'Cormorant Garamond', serif;
    font-size: clamp(1.2rem, 2.5vw, 1.55rem);
    font-style: italic;
    color: var(--navy);
    line-height: 1.65;
    border-left: 4px solid var(--red);
    padding: 18px 0 18px 24px;
    margin: 32px 0;
  }

  .about-highlight {
    background: #fff;
    border: 1px solid var(--rule);
    border-radius: 12px;
    padding: 24px;
    box-shadow: 0 16px 46px rgba(7,26,51,0.08);
  }

  .about-highlight h3 {
    font-size: 13px;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--red);
    margin: 14px 0 10px;
  }

  .about-highlight p {
    color: var(--muted);
    font-size: 14px;
    line-height: 1.7;
  }

  /* ── FOCUS GRID ── */
  .focus { background: var(--white); }

  .focus-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
    gap: 16px;
    margin-top: 40px;
  }

  .focus-item {
    background: #fff;
    border: 1px solid var(--rule);
    border-radius: 10px;
    padding: 22px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    box-shadow: 0 12px 32px rgba(7,26,51,0.05);
  }

  .focus-num {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--red-soft);
    color: var(--red);
    font-size: 16px;
    flex-shrink: 0;
  }

  .focus-text {
    font-size: 14px;
    color: var(--ink);
    font-weight: 500;
    line-height: 1.4;
  }

  /* ── DETAILS ── */
  .details { background: var(--navy); color: #DCE8F8; }

  .details .section-title { color: #fff; }
  .details .section-label { color: #FFB3BA; }
  .details .section-icon {
    background: rgba(255,255,255,0.10);
    color: #FFB3BA;
  }

  .details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
    margin-top: 40px;
  }

  .detail-card {
    border: 1px solid rgba(255,255,255,0.14);
    border-radius: 12px;
    padding: 24px;
    background: rgba(255,255,255,0.06);
  }

  .detail-card .card-icon {
    background: rgba(255,255,255,0.10);
    color: #FFB3BA;
    margin-bottom: 16px;
  }

  .detail-card h4 {
    font-size: 10px;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: #FFB3BA;
    margin-bottom: 10px;
    font-weight: 600;
  }

  .detail-card p {
    font-size: 15px;
    color: rgba(220,232,248,0.86);
    line-height: 1.6;
  }

  .detail-card strong { color: #fff; }

  /* ── FORM ── */
  .form-section { background: var(--surface); }

  .form-layout {
    display: grid;
    grid-template-columns: minmax(0, 0.82fr) minmax(360px, 1fr);
    gap: 42px;
    align-items: start;
  }

  .form-wrap {
    background: #fff;
    border: 1px solid rgba(7,26,51,0.14);
    border-radius: 14px;
    padding: 40px;
    max-width: 620px;
    box-shadow: 0 18px 55px rgba(7,26,51,0.10);
  }

  .form-aside {
    background: var(--navy);
    color: #DCE8F8;
    border-radius: 14px;
    padding: 30px;
    min-height: 420px;
    position: sticky;
    top: 24px;
  }

  .form-aside h3 {
    font-family: 'Cormorant Garamond', serif;
    color: #fff;
    font-size: 2rem;
    line-height: 1.15;
    margin: 16px 0 12px;
  }

  .form-aside p {
    color: rgba(220,232,248,0.78);
    font-size: 14px;
    line-height: 1.75;
  }

  .flow-list {
    display: grid;
    gap: 14px;
    list-style: none;
    margin-top: 26px;
  }

  .flow-list li {
    display: grid;
    grid-template-columns: 34px 1fr;
    gap: 12px;
    align-items: center;
    font-size: 14px;
    color: rgba(220,232,248,0.86);
  }

  .flow-list i {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(193,18,31,0.9);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
  }

  .form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
  }

  @media (max-width: 520px) {
    .form-row { grid-template-columns: 1fr; }
  }

  .field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 18px;
  }

  .field label {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 12px;
    font-weight: 600;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--muted);
  }

  .field input,
  .field select,
  .field textarea {
    border: 1px solid #CCD5E2;
    border-radius: 6px;
    padding: 11px 14px;
    font-family: 'Inter', sans-serif;
    font-size: 15px;
    color: var(--ink);
    background: #fff;
    outline: none;
    transition: border-color 0.15s, box-shadow 0.15s;
    width: 100%;
  }

  .field input:focus,
  .field select:focus,
  .field textarea:focus {
    border-color: var(--red);
    box-shadow: 0 0 0 3px rgba(193,18,31,0.12);
  }

  .field textarea { resize: vertical; min-height: 80px; }

  .field select { appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%235C6475' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 14px center; padding-right: 36px; }

  .mode-options {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
  }

  .mode-option {
    position: relative;
  }

  .mode-option input[type="radio"] {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
  }

  .mode-option label {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    padding: 16px 12px;
    border: 1.5px solid #CCD5E2;
    border-radius: 10px;
    cursor: pointer;
    text-transform: none;
    letter-spacing: 0;
    font-size: 14px;
    font-weight: 500;
    color: var(--muted);
    transition: all 0.15s;
    background: #fff;
  }

  .mode-option label .mode-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--surface);
    color: var(--navy-3);
    font-size: 17px;
  }

  .mode-option label .mode-sub {
    font-size: 11px;
    color: #999;
    font-weight: 400;
    text-align: center;
    line-height: 1.4;
  }

  .mode-option input[type="radio"]:checked + label {
    border-color: var(--red);
    background: var(--red-soft);
    color: var(--navy);
  }

  .ibadan-note {
    background: rgba(193,18,31,0.08);
    border-left: 3px solid var(--red);
    border-radius: 0 6px 6px 0;
    padding: 10px 14px;
    font-size: 13px;
    color: var(--muted);
    margin-top: 10px;
    display: none;
  }

  .ibadan-note.show { display: block; }

  .submit-btn {
    width: 100%;
    background: var(--red);
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 15px;
    font-family: 'Inter', sans-serif;
    font-size: 15px;
    font-weight: 600;
    letter-spacing: 0.06em;
    cursor: pointer;
    transition: background 0.15s, transform 0.15s;
    margin-top: 8px;
  }

  .submit-btn:hover { background: var(--red-dark); transform: translateY(-1px); }

  .form-footer {
    text-align: center;
    margin-top: 16px;
    font-size: 13px;
    color: var(--muted);
  }

  /* ── LOCATION ── */
  .location { background: var(--white); }

  .location-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
    margin-top: 40px;
  }

  @media (max-width: 580px) {
    .location-grid { grid-template-columns: 1fr; }
  }

  .loc-card {
    border: 1px solid var(--rule);
    border-radius: 12px;
    padding: 28px 24px;
    background: #fff;
    box-shadow: 0 12px 36px rgba(7,26,51,0.06);
  }

  .loc-card .card-icon { margin-bottom: 16px; }

  .loc-card h4 {
    font-size: 10px;
    letter-spacing: 0.18em;
    text-transform: uppercase;
    color: var(--red);
    font-weight: 600;
    margin-bottom: 14px;
  }

  .loc-card p {
    font-size: 14px;
    color: var(--muted);
    line-height: 1.65;
  }

  .loc-card strong { color: var(--ink); }

  .loc-card a {
    color: var(--red);
    text-decoration: none;
    font-weight: 500;
  }
  .loc-card a:hover { text-decoration: underline; }

  /* ── FOOTER ── */
  footer {
    background: var(--navy);
    color: rgba(220,232,248,0.62);
    text-align: center;
    padding: 40px 24px;
    font-size: 13px;
    line-height: 1.8;
  }

  footer strong { color: #fff; }

  /* ── MODAL ── */
  .modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(7,26,51,0.74);
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    z-index: 50;
  }

  .modal-backdrop.show { display: flex; }

  .modal {
    width: min(100%, 460px);
    background: #fff;
    border-radius: 14px;
    padding: 30px;
    text-align: center;
    box-shadow: 0 24px 70px rgba(0,0,0,0.28);
  }

  .modal-mark {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    background: var(--red-soft);
    color: var(--red);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    font-weight: 700;
    margin-bottom: 18px;
  }

  .modal h3 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 2rem;
    color: var(--navy);
    line-height: 1.1;
    margin-bottom: 10px;
  }

  .modal p {
    color: var(--muted);
    font-size: 15px;
    line-height: 1.7;
    margin-bottom: 22px;
  }

  .modal-actions {
    display: grid;
    gap: 10px;
  }

  .modal-whatsapp,
  .modal-close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 8px;
    padding: 13px 18px;
    font-family: 'Inter', sans-serif;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
  }

  .modal-whatsapp {
    background: #25D366;
    color: #052E16;
  }

  .modal-close {
    border: 1px solid #CCD5E2;
    background: #fff;
    color: var(--navy);
  }

  /* ── SCROLL ANIMATION ── */
  .reveal {
    opacity: 0;
    transform: translateY(20px);
    transition: opacity 0.55s ease, transform 0.55s ease;
  }
  .reveal.visible {
    opacity: 1;
    transform: none;
  }

  @media (max-width: 640px) {
    .form-wrap { padding: 28px 20px; }
    section { padding: 56px 20px; }
  }

  @media (max-width: 920px) {
    .hero { min-height: auto; padding-top: 64px; }
    .hero-inner,
    .about-grid,
    .form-layout {
      grid-template-columns: 1fr;
    }
    .hero-meta { grid-template-columns: 1fr; }
    .form-wrap { max-width: none; }
    .form-aside { position: static; min-height: auto; }
  }

  @media (max-width: 560px) {
    .hero { padding: 52px 20px; }
    .hero-panel { padding: 22px; }
    .hero-eyebrow { letter-spacing: 0.12em; }
    .hero-actions { align-items: stretch; }
    .hero-cta { width: 100%; justify-content: center; }
    .section-head { grid-template-columns: 1fr; }
    .mode-options { grid-template-columns: 1fr; }
    .form-layout { gap: 28px; }
  }
</style>
</head>
<body>

<!-- HERO -->
<header class="hero">
  <div class="hero-inner">
    <div class="hero-copy">
      <p class="hero-eyebrow"><i class="fa-solid fa-star"></i> A Three-Month Transformative Mentorship Program</p>
      <h1>All Round Wholeness<br>for Singles</h1>
      <p class="hero-acronym">AROWFOS</p>
      <div class="hero-rule"></div>
      <div class="hero-meta">
        <span><i class="fa-regular fa-calendar-days"></i> September - November 2026</span>
        <span><i class="fa-solid fa-flag-checkered"></i> Starts 6th September 2026</span>
        <span><i class="fa-solid fa-location-dot"></i> Physical &amp; Virtual</span>
      </div>
      <div class="pill"><i class="fa-solid fa-gift"></i> Admission is FREE</div>
      <div class="hero-actions">
        <a href="#register" class="hero-cta">Register Now <i class="fa-solid fa-arrow-right"></i></a>
      </div>
      <div class="hero-pastor">
        Convened by
        <strong>Pastor (Barr) Peniela Akintujoye</strong>
      </div>
    </div>

    <aside class="hero-panel" aria-label="Program summary">
      <div class="hero-panel-top">
        <span class="hero-panel-icon"><i class="fa-solid fa-heart-circle-check"></i></span>
        <div>
          <h3>Program Snapshot</h3>
          <strong>Weekly mentorship for intentional singles</strong>
        </div>
      </div>
      <ul class="panel-list">
        <li><i class="fa-solid fa-church"></i><span>Physical sessions at The Rhema House, Ojurin-Akobo, Ibadan.</span></li>
        <li><i class="fa-solid fa-video"></i><span>Virtual access through Facebook and YouTube live for participants outside Ibadan.</span></li>
        <li><i class="fa-solid fa-clipboard-check"></i><span>Classes, assignments, practical guidance, and community accountability.</span></li>
      </ul>
      <a href="#register" class="panel-link">Secure Your Free Seat <i class="fa-solid fa-arrow-right"></i></a>
    </aside>
  </div>
</header>

<hr class="gold-rule">

<!-- ABOUT -->
<section class="about reveal">
  <div class="container">
    <div class="about-grid">
      <div>
        <div class="section-head">
          <span class="section-icon"><i class="fa-solid fa-seedling"></i></span>
          <div>
            <p class="section-label">Why this program exists</p>
            <h2 class="section-title">Wholeness before partnership</h2>
          </div>
        </div>
        <blockquote>
          "Courtships and marriages thrive well with partners who had built a wholesome life individually long before they met."
        </blockquote>
        <p class="section-body">
          The time of singleness is not purposeless. It is a season to invest in personal growth - spiritually, intellectually, financially, and emotionally - <em>long before</em> a romantic relationship is considered.
        </p>
        <br>
        <p class="section-body">
          This three-month mentorship is designed to help you attain growth and stability in these critical areas, giving you a far greater chance at a stable, fulfilling life in courtship, marriage, and in the pursuit of your God-given purpose.
        </p>
        <br>
        <p class="section-body">
          If you are at a stage where you need clarity, spiritual growth, emotional healing, a career boost, financial intelligence, or a momentous take-off into your divine destiny - <strong>this program is for you.</strong>
        </p>
      </div>
      <aside class="about-highlight">
        <span class="card-icon"><i class="fa-solid fa-route"></i></span>
        <h3>Designed For Growth</h3>
        <p>AROWFOS brings clarity, mentoring, and accountability into one focused season so participants can build a stronger life before stepping into courtship or marriage.</p>
      </aside>
    </div>
  </div>
</section>

<hr class="gold-rule">

<!-- FOCUS AREAS -->
<section class="focus reveal">
  <div class="container">
    <div class="section-head">
      <span class="section-icon"><i class="fa-solid fa-layer-group"></i></span>
      <div>
        <p class="section-label">Program focus areas</p>
        <h2 class="section-title">What you'll grow in</h2>
      </div>
    </div>
    <div class="focus-grid">
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-hands-praying"></i></span><span class="focus-text">Spiritual Growth</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-briefcase"></i></span><span class="focus-text">Personal &amp; Career Development</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-compass"></i></span><span class="focus-text">Purpose Discovery</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-coins"></i></span><span class="focus-text">Financial Intelligence</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-heart-pulse"></i></span><span class="focus-text">Healing From Emotional Wounds</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-people-arrows"></i></span><span class="focus-text">Growing Healthy Relationships</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-hourglass-half"></i></span><span class="focus-text">What to Do While Waiting</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-person-circle-check"></i></span><span class="focus-text">Avoiding Marital Delay</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-ring"></i></span><span class="focus-text">Before You Say Yes</span></div>
      <div class="focus-item"><span class="focus-num"><i class="fa-solid fa-comments"></i></span><span class="focus-text">Before You Ask That Lady Out</span></div>
    </div>
  </div>
</section>

<hr class="gold-rule">

<!-- PROGRAM DETAILS -->
<section class="details reveal">
  <div class="container">
    <div class="section-head">
      <span class="section-icon"><i class="fa-solid fa-calendar-check"></i></span>
      <div>
        <p class="section-label">Program details</p>
        <h2 class="section-title">What to expect</h2>
      </div>
    </div>
    <p style="color: rgba(220,232,248,0.78); max-width: 600px; font-size: 15px; line-height: 1.8;">
      You will interact one-on-one with the Convener and other highly valued resource persons, enjoying a tailored focus even while learning in a group. Weekly classes and assignments will push you - but in the end, your life will have received an invaluable propelling force.
    </p>
    <div class="details-grid">
      <div class="detail-card">
        <span class="card-icon"><i class="fa-regular fa-calendar"></i></span>
        <h4>Duration</h4>
        <p><strong>September - November 2026</strong><br>Commencing 6th September 2026</p>
      </div>
      <div class="detail-card">
        <span class="card-icon"><i class="fa-regular fa-clock"></i></span>
        <h4>Schedule</h4>
        <p><strong>Every Sunday</strong><br>4:30 PM - 6:30 PM</p>
      </div>
      <div class="detail-card">
        <span class="card-icon"><i class="fa-solid fa-tower-broadcast"></i></span>
        <h4>Mode</h4>
        <p><strong>Physical &amp; Virtual</strong><br>Facebook &amp; YouTube live for virtual</p>
      </div>
      <div class="detail-card">
        <span class="card-icon"><i class="fa-solid fa-gift"></i></span>
        <h4>Cost</h4>
        <p><strong>Completely Free</strong><br>Investment of time and commitment required</p>
      </div>
    </div>
  </div>
</section>

<hr class="gold-rule">

<!-- LOCATION -->
<section class="location reveal">
  <div class="container">
    <div class="section-head">
      <span class="section-icon"><i class="fa-solid fa-map-location-dot"></i></span>
      <div>
        <p class="section-label">Where to find us</p>
        <h2 class="section-title">Join us in person or online</h2>
      </div>
    </div>
    <div class="location-grid">
      <div class="loc-card">
        <span class="card-icon"><i class="fa-solid fa-location-dot"></i></span>
        <h4>Physical (Ibadan)</h4>
        <p>
          <strong>The Rhema House</strong><br>
          MTN Office, Adjacent Omololu Hospital<br>
          Ojurin-Akobo, Ibadan<br><br>
          Sundays, 4:30 PM - 6:30 PM<br><br>
          <em>Ibadan residents are strongly encouraged to attend physically for maximum effectiveness.</em>
        </p>
      </div>
      <div class="loc-card">
        <span class="card-icon"><i class="fa-solid fa-globe"></i></span>
        <h4>Virtual (Outside Ibadan)</h4>
        <p>
          Live-streamed every Sunday on:<br><br>
          <strong>Facebook:</strong> <a href="https://facebook.com" target="_blank">@Peniela Akintujoye</a><br>
          <strong>YouTube:</strong> <a href="https://youtube.com" target="_blank">@Peniela Akintujoye</a><br><br>
          Available to participants across Nigeria and beyond.
        </p>
      </div>
    </div>
  </div>
</section>

<hr class="gold-rule">

<!-- REGISTRATION FORM -->
<section class="form-section reveal" id="register">
  <div class="container form-layout">
    <aside class="form-aside">
      <span class="hero-panel-icon"><i class="fa-solid fa-pen-to-square"></i></span>
      <h3>Secure your spot in the mentorship</h3>
      <p>
        This program is not for the lazy. You will attend weekly classes and submit assignments. If you are ready for the next level, we welcome you on board.
      </p>
      <ul class="flow-list">
        <li><i class="fa-solid fa-user-check"></i><span>Complete your registration details.</span></li>
        <li><i class="fa-solid fa-database"></i><span>Your information is saved securely.</span></li>
        <li><i class="fa-brands fa-whatsapp"></i><span>Join the WhatsApp group after submission.</span></li>
      </ul>
    </aside>

    <div>
      <div class="section-head">
        <span class="section-icon"><i class="fa-solid fa-file-signature"></i></span>
        <div>
          <p class="section-label">Registration</p>
          <h2 class="section-title">Tell us about you</h2>
        </div>
      </div>

      <div class="form-wrap" id="formWrap">
        <form id="regForm" method="post" action="#register" novalidate>

        <div class="form-row">
          <div class="field">
            <label for="fname"><i class="fa-regular fa-user"></i> First name</label>
            <input type="text" id="fname" name="fname" value="<?= e($formValues['fname']) ?>" placeholder="Adaeze" required>
          </div>
          <div class="field">
            <label for="lname"><i class="fa-regular fa-user"></i> Last name</label>
            <input type="text" id="lname" name="lname" value="<?= e($formValues['lname']) ?>" placeholder="Okonkwo" required>
          </div>
        </div>

        <div class="field">
          <label for="email"><i class="fa-regular fa-envelope"></i> Email address</label>
          <input type="email" id="email" name="email" value="<?= e($formValues['email']) ?>" placeholder="you@example.com" required>
        </div>

        <div class="field">
          <label for="phone"><i class="fa-solid fa-phone"></i> Phone number</label>
          <input type="tel" id="phone" name="phone" value="<?= e($formValues['phone']) ?>" placeholder="+234 800 000 0000" required>
        </div>

        <div class="field">
          <label for="age"><i class="fa-solid fa-cake-candles"></i> Age range</label>
          <select id="age" name="age" required>
            <option value="" disabled <?= $formValues['age'] === '' ? 'selected' : '' ?>>Select your age range</option>
            <option <?= $formValues['age'] === '18 - 24' ? 'selected' : '' ?>>18 - 24</option>
            <option <?= $formValues['age'] === '25 - 30' ? 'selected' : '' ?>>25 - 30</option>
            <option <?= $formValues['age'] === '31 - 35' ? 'selected' : '' ?>>31 - 35</option>
            <option <?= $formValues['age'] === '36 - 40' ? 'selected' : '' ?>>36 - 40</option>
            <option <?= $formValues['age'] === '41 and above' ? 'selected' : '' ?>>41 and above</option>
          </select>
        </div>

        <div class="field">
          <label for="location"><i class="fa-solid fa-map-pin"></i> City / State</label>
          <input type="text" id="location" name="location" value="<?= e($formValues['location']) ?>" placeholder="e.g. Ibadan, Oyo State" required>
        </div>

        <div class="field">
          <label><i class="fa-solid fa-tower-broadcast"></i> Participation mode</label>
          <div class="mode-options">
            <div class="mode-option">
              <input type="radio" name="mode" id="modePhysical" value="Physical" <?= $formValues['mode'] === 'Physical' ? 'checked' : '' ?>>
              <label for="modePhysical">
                <span class="mode-icon"><i class="fa-solid fa-building-columns"></i></span>
                Physical
                <span class="mode-sub">Attend in Ibadan</span>
              </label>
            </div>
            <div class="mode-option">
              <input type="radio" name="mode" id="modeVirtual" value="Virtual" <?= $formValues['mode'] === 'Virtual' ? 'checked' : '' ?>>
              <label for="modeVirtual">
                <span class="mode-icon"><i class="fa-solid fa-laptop"></i></span>
                Virtual
                <span class="mode-sub">Facebook / YouTube</span>
              </label>
            </div>
          </div>
          <div class="ibadan-note" id="ibadanNote">
            <i class="fa-solid fa-location-dot"></i> We encourage all <strong>Ibadan residents</strong> to attend physically for the most impactful experience.
          </div>
        </div>

        <div class="field">
          <label for="hear"><i class="fa-solid fa-bullhorn"></i> How did you hear about AROWFOS?</label>
          <select id="hear" name="hear">
            <option value="" disabled <?= $formValues['hear'] === '' ? 'selected' : '' ?>>Select an option</option>
            <option <?= $formValues['hear'] === 'Social media (Facebook / Instagram)' ? 'selected' : '' ?>>Social media (Facebook / Instagram)</option>
            <option <?= $formValues['hear'] === 'YouTube' ? 'selected' : '' ?>>YouTube</option>
            <option <?= $formValues['hear'] === 'Friend or family' ? 'selected' : '' ?>>Friend or family</option>
            <option <?= $formValues['hear'] === 'Church / fellowship' ? 'selected' : '' ?>>Church / fellowship</option>
            <option <?= $formValues['hear'] === "Pastor Peniela's page" ? 'selected' : '' ?>>Pastor Peniela's page</option>
            <option <?= $formValues['hear'] === 'Other' ? 'selected' : '' ?>>Other</option>
          </select>
        </div>

        <div class="field">
          <label for="expectation"><i class="fa-regular fa-message"></i> What do you hope to gain? <span style="font-weight:400;text-transform:none;letter-spacing:0;color:#8B94A6">(optional)</span></label>
          <textarea id="expectation" name="expectation" placeholder="Share briefly what you're trusting God for through this program…"><?= e($formValues['expectation']) ?></textarea>
        </div>

        <?php if ($formErrors): ?>
          <div id="formError" style="color:#C1121F; font-size:13px; margin-bottom:12px;">
            <?= e($formErrors[0]) ?>
          </div>
        <?php else: ?>
          <div id="formError" style="color:#C1121F; font-size:13px; margin-bottom:12px; display:none;"></div>
        <?php endif; ?>

        <button type="submit" class="submit-btn">Register - It's Free <i class="fa-solid fa-arrow-right"></i></button>
        <p class="form-footer">No payment required. Just show up ready to grow.</p>
        </form>
      </div>
    </div>
  </div>
</section>

<?php if ($modalState): ?>
  <div class="modal-backdrop show" id="whatsappModal" role="dialog" aria-modal="true" aria-labelledby="whatsappTitle">
    <div class="modal">
      <div class="modal-mark"><i class="fa-solid fa-check"></i></div>
      <h3 id="whatsappTitle"><?= $modalState === 'duplicate' ? 'You are already registered' : 'Registration received' ?></h3>
      <p>
        <?= $modalState === 'duplicate'
          ? 'We found your details already in our registration list. Please join the WhatsApp group so you can receive program updates.'
          : 'Thank you for registering for AROWFOS. The next step is to join the official WhatsApp group for updates and reminders.'
        ?>
      </p>
      <div class="modal-actions">
        <a class="modal-whatsapp" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Join WhatsApp Group</a>
        <button class="modal-close" type="button" data-close-modal>Close</button>
      </div>
    </div>
  </div>
<?php endif; ?>

<!-- FOOTER -->
<footer>
  <strong><i class="fa-solid fa-heart-circle-check"></i> AROWFOS - All Round Wholeness for Singles</strong><br>
  A program by Pastor (Barr) Peniela Akintujoye<br>
  The Rhema House · Ojurin-Akobo, Ibadan<br><br>
  <span>September - November 2026 &nbsp;·&nbsp; Free admission &nbsp;·&nbsp; Physical &amp; Virtual</span>
</footer>

<script>
  // Scroll reveal
  const reveals = document.querySelectorAll('.reveal');
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); } });
  }, { threshold: 0.1 });
  reveals.forEach(el => observer.observe(el));

  // Mode selection — show Ibadan note
  const ibadanNote = document.getElementById('ibadanNote');
  const checkedMode = document.querySelector('input[name="mode"]:checked');
  if (checkedMode) {
    ibadanNote.classList.toggle('show', checkedMode.value === 'Virtual');
  }

  document.querySelectorAll('input[name="mode"]').forEach(radio => {
    radio.addEventListener('change', function() {
      ibadanNote.classList.toggle('show', this.value === 'Virtual');
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach(button => {
    button.addEventListener('click', function() {
      const modal = document.getElementById('whatsappModal');
      if (modal) modal.classList.remove('show');
    });
  });
</script>
</body>
</html>
