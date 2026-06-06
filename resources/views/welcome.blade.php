docker exec -it cs_app sh -c "cat > resources/views/welcome.blade.php <<'EOF'
<!DOCTYPE html>
<html lang=\"fr\">
<head>
    <meta charset=\"UTF-8\">
    <title>Cour Supreme</title>
</head>
<body>
    <h1>Cour Supreme</h1>
    <a href=\"/login\">Connexion</a>
</body>
</html>
EOF"