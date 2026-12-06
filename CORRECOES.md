# Correções aplicadas — Fases 0 e 1

## Fase 0 — Segurança
- Recuperação de senha refeita: sem dependência da pasta PHPMailer que
  faltava (era a causa do erro 500), token guardado só como hash,
  validade de 1 hora, uso único e sem link de teste na tela.
- `redefinir_senha.php` gravava na coluna `senha`; agora grava em
  `senha_hash`, a mesma usada no login.
- Nova página `alterar_senha.php` (troca de senha no perfil, com a
  senha atual) e redefinição de senha de usuários no painel admin.
- 2FA (TOTP) para o administrador em `admin_2fa.php`, com códigos de
  recuperação; o login pede o código quando o 2FA está ativo.
- Senhas novas: mínimo 8 caracteres, 1 maiúscula e 1 número.
- `config.php` sem credenciais: usa `config.local.php` (fora do Git)
  ou variáveis de ambiente. Veja `config.example.php`.
- Sessão com cookie HttpOnly/SameSite e Secure em HTTPS.

## Fase 1 — Pagamento
- Preço calculado só no servidor (`precos.php`): o navegador envia
  plano, produtos+quantidade ou valor de consulta combinado; preço
  adulterado na URL/formulário é ignorado.
- Pix registra descrição do item, tipo e `txid` aleatório; o painel
  mostra o que foi comprado.
- "Outro valor" corrigido (o campo não existia nas páginas) e planos
  pré-selecionados a partir da página de planos.
- Cartão somente via gateway (Mercado Pago Checkout Pro) em
  `cartao_process.php` + `webhook_mp.php`; nenhum dado de cartão
  passa pelo site. Sem token configurado, o botão avisa que está
  indisponível.
- Checkout busca os preços no servidor (`resumo_pedido.php`); a loja
  envia só o ID do produto.

## Validações rápidas
- Agendamento validado no servidor: expediente seg–sex 8h–18h,
  sábado 8h–12h, sem datas passadas e até 90 dias.
- Sala de vídeo com token aleatório do servidor (antes era o nome do
  paciente + 4 dígitos); o painel ganhou "Entrar na sala".
- `schema.sql` atualizado e `migracao-fase0-fase1.sql` para o banco
  que já existe. Instalação: `Clinica/INSTALACAO-CORRECOES.md`.

## Testes
- `php testes/testes.php` — 29 verificações (TOTP, Pix, preços,
  adulteração, estoque, agendamento) — todas passando.
- Smoke test local dos fluxos: recuperação/redefinição de senha,
  reset pelo admin, troca de senha, ativação do 2FA, Pix de plano e
  de produto adulterado, agendamento e sala de vídeo.

## Fora do escopo (decisão do dono)
- Números de WhatsApp e endereço/mapa não foram alterados.
