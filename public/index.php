<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>
        <?php 
            // Fallback to a default title if $pageTitle isn't specified
            echo isset($pageTitle) ? $pageTitle : "Mouhadjer/Badro"; 
            // Test database connection
            $host = 'db'; // Uses the service name from docker-compose
            $user = 'dev_user';
            $pass = 'dev_password';
            $dbname = 'my_local_db';

            try {
                $conn = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                echo "<p style='color: green;'>[OK] Successfully connected to the MySQL Database!</p>";
            } catch(PDOException $e) {
                echo "<p style='color: red;'>[FAIL] Connection failed: " . $e->getMessage() . "</p>";
            }
        ?>
    </title>
</head>
<body>

    <div style="background: #1C2127; border-bottom: 2px solid #FF6633; padding: 12px 16px; margin: -8px -8px 20px -8px; font-family: sans-serif; display: flex; justify-content: space-between; align-items: center;">
        <span style="color: #FFFFFF; font-weight: bold; font-family: monospace;">[TP02] WEB SECURITY LAB</span>
        <div>
            <a href="tp2.php" style="background: #FF6633; color: #FFFFFF; padding: 6px 14px; text-decoration: none; border-radius: 4px; font-size: 13px; font-weight: bold;">Accéder au Dashboard TP02 &rarr;</a>
        </div>
    </div>

    <?php
        echo "<h1>Hello from your Docker-powered WAMP environment!</h1>";
    ?>
        <a href="headers.php">headers</a>
        <a href="get.php">get</a>
        <a href="post.php">post</a>

        <form action="get.php" method="get">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name">
            <label for="city">City:</label>
            <input type="text" id="city" name="city">
            <input type="submit" value="Submit">
        </form>
        <form action="post.php" method="post">
            <label for="name">Name:</label>
            <input type="text" id="name" name="name">
            <label for="message">message:</label>
            <input type="text" id="message" name="message">
            <input type="submit" value="Submit">
        </form>
        <?php include('footer.php'); ?>
</body>
