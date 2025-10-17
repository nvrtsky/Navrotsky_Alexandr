<?php
// Simple CRM Kanban UI
?><!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>CRM — Воронка</title>
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
  <div class="header-bar">
    <h1>CRM — Воронка</h1>
    <div class="toolbar">
      <form id="createLeadForm" class="form-inline">
        <input class="input" type="text" name="title" placeholder="Название сделки" required />
        <input class="input" type="text" name="contact" placeholder="Контакт" />
        <input class="input" type="number" name="value" placeholder="Сумма" min="0" step="1000" />
        <select id="stageSelect" name="stageId"></select>
        <button class="button primary" type="submit">Добавить</button>
      </form>
    </div>
  </div>

  <div class="container">
    <div id="board" class="board"></div>
  </div>

  <script src="assets/js/app.js"></script>
</body>
</html>
