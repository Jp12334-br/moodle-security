<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Developer CLI tool to toggle or set Safe Exam Browser validation state for users.
 *
 * Usage:
 *   php toggle_validation.php                       (Toggles validation for default admin)
 *   php toggle_validation.php --list                (Lists all users with ID, username, email and SEB status)
 *   php toggle_validation.php --username=student1   (Toggles validation for student1)
 *   php toggle_validation.php --email=user@test.com (Toggles validation for user by email)
 *   php toggle_validation.php --userid=3 --validate (Forces validation for user 3)
 *   php toggle_validation.php --userid=3 --invalidate (Revokes validation for user 3)
 *   php toggle_validation.php --userid=3 --status   (Checks current status without altering)
 */

define('CLI_SCRIPT', true);

if (file_exists(__DIR__ . '/../../../config.php')) {
    require('/var/www/html/config.php');
} else {
    require(__DIR__ . '/../../../../config.php');
}
require_once($CFG->libdir . '/clilib.php');

use local_exam_seb\validation_service;

global $DB;

[$options, $unrecognized] = cli_get_params(
    [
        'help'       => false,
        'list'       => false,
        'username'   => '',
        'email'      => '',
        'userid'     => 0,
        'validate'   => false,
        'invalidate' => false,
        'toggle'     => false,
        'status'     => false,
    ],
    [
        'h' => 'help',
        'l' => 'list',
        'u' => 'username',
        'e' => 'email',
        'i' => 'userid',
        'v' => 'validate',
        'x' => 'invalidate',
        't' => 'toggle',
        's' => 'status',
    ]
);

if ($unrecognized) {
    $unrecognized = implode("\n  ", $unrecognized);
    cli_error("Opções desconhecidas:\n  {$unrecognized}");
}

if ($options['help']) {
    $help = <<<EOF
Alterna ou define o estado de validacao do Safe Exam Browser (SEB) para testes/desenvolvimento.

Opcoes:
-l, --list             Lista todos os usuarios (ID, Login, Nome, E-mail e Status SEB)
-u, --username=NOME    Nome de usuario (login) ou e-mail a ser consultado/alterado
-e, --email=EMAIL      E-mail do usuario a ser consultado/alterado
-i, --userid=ID        ID numerico do usuario no Moodle
-v, --validate         Forca a concessao de passe valido (30 dias)
-x, --invalidate       Revoga/invalida o passe do usuario
-t, --toggle           Inverte o estado atual (padrao se nenhuma acao for indicada)
-s, --status           Apenas exibe o estado atual sem modificar
-h, --help             Exibe esta mensagem de ajuda

Exemplos:
  php toggle_validation.php --list
  php toggle_validation.php --username=aluno1
  php toggle_validation.php --email=student@example.invalid
  php toggle_validation.php --userid=5 --validate
  php toggle_validation.php --status

EOF;
    echo $help;
    exit(0);
}

// ---------------------------------------------------------
// Opção: Listar todos os usuários do Moodle com status SEB
// ---------------------------------------------------------
if ($options['list']) {
    echo "========================================================================================\n";
    echo "                   Moodle Security SEB - Lista de Usuários do Moodle e Status SEB                   \n";
    echo "========================================================================================\n";
    
    // Busca usuários ativos (exclui deletados e usuário guest padrão)
    $sql = "SELECT id, username, firstname, lastname, email, suspended
              FROM {user}
             WHERE deleted = 0 AND id > 1
          ORDER BY id ASC";
    $users = $DB->get_records_sql($sql);

    if (empty($users)) {
        echo "Nenhum usuário encontrado.\n";
        exit(0);
    }

    printf("%-5s | %-16s | %-24s | %-26s | %s\n", "ID", "LOGIN", "NOME COMPLETO", "E-MAIL", "STATUS SEB");
    echo str_repeat("-", 88) . "\n";

    foreach ($users as $u) {
        $fullname = trim($u->firstname . ' ' . $u->lastname);
        if (mb_strlen($fullname) > 23) {
            $fullname = mb_substr($fullname, 0, 20) . '...';
        }
        $username = mb_strlen($u->username) > 15 ? mb_substr($u->username, 0, 12) . '...' : $u->username;
        $email = mb_strlen($u->email) > 25 ? mb_substr($u->email, 0, 22) . '...' : $u->email;

        $is_valid = validation_service::is_valid((int) $u->id);
        $status_text = $is_valid ? "VALIDADO (Ativo)" : "Nao Validado";

        printf("%-5d | %-16s | %-24s | %-26s | %s\n", $u->id, $username, $fullname, $email, $status_text);
    }
    echo "========================================================================================\n";
    echo "Total de usuários: " . count($users) . "\n";
    exit(0);
}

// ---------------------------------------------------------
// Busca o usuário alvo (por ID, username ou e-mail)
// ---------------------------------------------------------
$targetuser = null;

if (!empty($options['userid'])) {
    $targetuser = $DB->get_record('user', ['id' => (int) $options['userid'], 'deleted' => 0]);
    if (!$targetuser) {
        cli_error("Usuario com ID {$options['userid']} nao foi encontrado.");
    }
} elseif (!empty($options['email'])) {
    $email = trim(core_text::strtolower($options['email']));
    $targetuser = $DB->get_record_select('user', 'LOWER(email) = :email AND deleted = 0', ['email' => $email], '*', IGNORE_MULTIPLE);
    if (!$targetuser) {
        cli_error("Usuario com e-mail '{$options['email']}' nao foi encontrado.");
    }
} elseif (!empty($options['username'])) {
    $query = trim($options['username']);
    
    // 1. Tenta buscar exatamente por username
    $targetuser = $DB->get_record('user', ['username' => $query, 'deleted' => 0]);

    // 2. Se não encontrou ou se o valor parece um e-mail, busca por email
    if (!$targetuser) {
        $low = core_text::strtolower($query);
        $targetuser = $DB->get_record_select('user', 'LOWER(email) = :email AND deleted = 0', ['email' => $low], '*', IGNORE_MULTIPLE);
    }

    if (!$targetuser) {
        cli_error("Usuario ou e-mail '{$options['username']}' nao foi encontrado.");
    }
} else {
    // Padrão: Administrador principal do site
    $targetuser = get_admin();
    if (!$targetuser) {
        $targetuser = $DB->get_record_select('user', 'id > 1 AND deleted = 0', [], '*', IGNORE_MULTIPLE);
    }
    if (!$targetuser) {
        cli_error("Nenhum usuario disponivel no banco de dados.");
    }
}

$userid = (int) $targetuser->id;
$fullname = trim($targetuser->firstname . ' ' . $targetuser->lastname);
$was_valid = validation_service::is_valid($userid);
$expiry_before = validation_service::get_expiry($userid);

echo "======================================================\n";
echo " Moodle Security SEB - Ferramenta de Teste de Validação\n";
echo "======================================================\n";
echo "Usuário: {$fullname}\n";
echo "Login:   {$targetuser->username} (id={$userid})\n";
echo "E-mail:  {$targetuser->email}\n";
echo "Estado anterior: " . ($was_valid ? "VALIDADO (expira em " . userdate($expiry_before) . ")" : "NÃO VALIDADO") . "\n";

if ($options['status']) {
    echo "Ação: Nenhuma (somente consulta de status).\n";
    exit(0);
}

if ($options['validate']) {
    validation_service::record($userid);
    $action_text = "VALIDADO FORÇADO (+30 dias)";
} elseif ($options['invalidate']) {
    validation_service::invalidate($userid);
    $action_text = "INVALIDADO FORÇADO";
} else {
    // Default: toggle.
    $new_status = validation_service::toggle($userid);
    $action_text = $new_status ? "ALTERNADO PARA VALIDADO (+30 dias)" : "ALTERNADO PARA NÃO VALIDADO";
}

$is_now_valid = validation_service::is_valid($userid);
$expiry_after = validation_service::get_expiry($userid);

echo "Ação: {$action_text}\n";
echo "Estado atual:    " . ($is_now_valid ? "VALIDADO (expira em " . userdate($expiry_after) . ")" : "NÃO VALIDADO") . "\n";
echo "======================================================\n";
exit(0);
