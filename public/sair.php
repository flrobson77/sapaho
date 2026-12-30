<?php

declare(strict_types=1);

require __DIR__ . '/../app/inicio.php';

// Só por formulário: com um link comum, outro site poderia desconectar a pessoa
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valido()) {
    sair();
}
redirecionar('index.php');
