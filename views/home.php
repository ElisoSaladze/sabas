<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= APP_NAME ?> - Home</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header>
        <h1><?= APP_NAME ?></h1>
        <nav>
            <a href="index.php">Home</a>
            <a href="index.php?page=about">About</a>
        </nav>
    </header>

    <main>
        <h2>Welcome</h2>
        <p>This is a simple PHP project.</p>
    </main>

    <footer>
        <p>&copy; <?= date('Y') ?> <?= APP_NAME ?></p>
    </footer>
</body>
</html>
