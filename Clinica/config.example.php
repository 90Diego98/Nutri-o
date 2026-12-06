<?php
// Copie este arquivo para config.local.php e preencha com os dados
// reais da hospedagem. O config.local.php NUNCA deve ir para o GitHub
// (ele já está no .gitignore).

define('DB_HOST', 'PREENCHER_HOST');
define('DB_NAME', 'PREENCHER_BANCO');
define('DB_USER', 'PREENCHER_USUARIO');
define('DB_PASS', 'PREENCHER_SENHA');

// Endereço público do site, sem barra no final.
define('SITE_URL', 'https://raiz-nutriente.ct.ws');

// Pix: chave que recebe, nome do recebedor (até 25 letras) e cidade (até 15).
define('PIX_CHAVE', '+5517988153348');
define('PIX_NOME', 'DIEGO GOMES');
define('PIX_CIDADE', 'SAO JOSE DO RIO PRETO');

// Remetente dos e-mails de recuperação de senha.
define('MAIL_FROM', 'contato@raizenutriente.com.br');

// Cartão de crédito via Mercado Pago (opcional). Sem o token, o botão
// de cartão avisa que está indisponível e o Pix continua funcionando.
// define('MERCADO_PAGO_ACCESS_TOKEN', 'PREENCHER_TOKEN');
