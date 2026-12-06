# Instalação das correções (Fases 0 e 1)

## Antes de tudo
1. Faça backup dos arquivos do site e do banco (phpMyAdmin → Exportar).
2. Troque a senha do banco na hospedagem: a antiga estava no `config.php`
   de um repositório público do GitHub.
3. Troque também a senha da conta admin do site.

## Passos
1. Envie os arquivos corrigidos para a hospedagem (pasta do site).
2. Crie `config.local.php` a partir de `config.example.php`, com host,
   banco, usuário e a NOVA senha do banco. Confira `SITE_URL`, a chave
   Pix e o e-mail remetente. Não envie `config.local.php` ao GitHub.
3. No phpMyAdmin, rode `migracao-fase0-fase1.sql` uma vez.
4. Entre como admin e ative o 2FA em "Autenticação em duas etapas".
   Guarde os códigos de recuperação fora do celular.
5. (Opcional, cartão) Crie uma conta no Mercado Pago, pegue o Access
   Token de produção e coloque em `MERCADO_PAGO_ACCESS_TOKEN` no
   `config.local.php`. Sem isso, o botão de cartão avisa que está
   indisponível e o Pix funciona normalmente.

## Testes rápidos depois de instalar
- "Esqueci minha senha": pedir o link, abrir o e-mail, criar senha nova
  e entrar com ela. O link antigo não pode funcionar de novo.
- Perfil → Alterar senha: trocar e entrar de novo.
- Painel admin → Usuários: redefinir a senha de uma conta de teste.
- Pagamento: escolher um plano e gerar o Pix; conferir no painel se o
  pagamento aparece com a descrição do plano e o código (txid).
- Loja: comprar um produto e conferir se o valor é o da loja; mudar o
  preço na URL não pode mudar o valor cobrado.
- Agendamento: tentar domingo e horário fora do expediente; o site
  precisa recusar.
- Consulta online: confirmar um agendamento online no painel e usar
  "Entrar na sala"; o paciente entra pela mesma sala no perfil.

## Se algo der errado (voltar atrás)
1. Restaure os arquivos do backup.
2. A migração só adiciona colunas/tabelas; os arquivos antigos ignoram
   as colunas novas, então não é preciso desfazer o banco.
