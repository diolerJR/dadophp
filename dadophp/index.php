<?php
$dotCoordinates = [
  1 => [[50, 50]],
  2 => [[25, 25], [75, 75]],
  3 => [[25, 25], [50, 50], [75, 75]],
  4 => [[25, 25], [75, 25], [25, 75], [75, 75]],
  5 => [[25, 25], [75, 25], [50, 50], [25, 75], [75, 75]],
  6 => [[25, 25], [75, 25], [25, 50], [75, 50], [25, 75], [75, 75]]
];

function randomDice(): int {
  return random_int(1, 6);
}

function createDiceSvg(int $value, array $dotCoordinates): string {
  $dots = '';
  foreach ($dotCoordinates[$value] as [$x, $y]) {
    $dots .= "<circle cx=\"$x\" cy=\"$y\" r=\"8\" fill=\"#111\" />";
  }
  return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
    . '<rect x="4" y="4" width="92" height="92" rx="16" ry="16" fill="#fff" stroke="#333" stroke-width="5" />'
    . $dots
    . '</svg>';
}

function normalizePrediction(string $value): string {
  $value = trim(strtolower($value));
  return iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $currentDice = filter_input(INPUT_POST, 'current_dice', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 6]
  ]) ?: randomDice();

  $userPrediction = normalizePrediction($_POST['prediction'] ?? '');
  $predictionValue = $userPrediction;

  if (!in_array($userPrediction, ['mayor', 'menor'], true)) {
    $message = "Escribe una predicción válida: mayor o menor.";
    $displayDice = $currentDice;
  } else {
    $nextDice = randomDice();
    $isEqual = $nextDice === $currentDice;
    $isCorrect = ($userPrediction === 'mayor') ? ($nextDice > $currentDice) : ($nextDice < $currentDice);

    if ($isEqual) {
      $message = "Salió un $nextDice. Empate: no cuenta como acierto.";
    } elseif ($isCorrect) {
      $message = "Salió un $nextDice. ¡Acertaste!";
    } else {
      $message = "Salió un $nextDice. Fallaste.";
    }

    $currentDice = $nextDice;
    $displayDice = $nextDice;
  }
} else {
  $currentDice = randomDice();
  $displayDice = $currentDice;
  $message = "La máquina empezó con un $currentDice.";
  $predictionValue = '';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Higher or Lower - Dado</title>
  <link rel="stylesheet" href="css/styles.css" />
</head>
<body>
  <main class="game">
    <h1>Higher or Lower</h1>
    <p class="subtitle">Adivina si el siguiente dado será mayor o menor.</p>

    <section class="dice-panel" aria-live="polite">
      <p class="label">Número actual:</p>
      <div class="dice-image" aria-label="Cara del dado actual: <?= htmlspecialchars((string)$displayDice) ?>">
        <?= createDiceSvg($displayDice, $dotCoordinates) ?>
      </div>
    </section>

    <form method="post" action="">
      <input type="hidden" name="current_dice" value="<?= htmlspecialchars((string)$currentDice) ?>" />
      <section class="controls">
        <label for="prediction">Escribe tu predicción by Jorge.G</label>
        <input
          id="prediction"
          name="prediction"
          type="text"
          placeholder="mayor o menor"
          pattern="^(mayor|menor)$"
          title="Solo se permite: mayor o menor"
          autocomplete="off"
          value="<?= htmlspecialchars($predictionValue) ?>"
            autofocus
          />
        <button id="roll-btn" type="submit">Lanzar dado</button>
      </section>
    </form>

    <p id="message" class="message"><?= htmlspecialchars($message) ?></p>
  </main>
</body>
</html>
