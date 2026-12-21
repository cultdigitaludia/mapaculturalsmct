# Patches locais

Este diretório guarda customizações necessárias em dependências externas que não
podem ser publicadas diretamente nos repositórios oficiais.

## MultipleLocalAuth

O arquivo `MultipleLocalAuth-uberlandia.patch` adiciona ao plugin oficial:

- validação de CPF e CNPJ conforme o tipo selecionado no cadastro;
- suporte ao CNPJ numérico e alfanumérico com dígitos verificadores por módulo 11;
- normalização e verificação de documentos já cadastrados;
- correção da consulta que tratava linhas SQL como entidades e gerava warnings ao
  acessar `owner` e `status`;
- recusa do login quando há erro e a senha está certa (conta bloqueada por excesso
  de tentativas, CPF em mais de uma conta ou e-mail não confirmado). O plugin
  oficial devolvia a mensagem de erro, mas deixava a sessão logada e retirava o
  bloqueio;
- fim do bloqueio ao redefinir a senha pelo e-mail, como a mensagem de bloqueio
  promete. O plugin oficial procurava a conta por um campo que esse formulário não
  envia;
- contagem de tentativas erradas também no login por CPF e com o e-mail escrito em
  maiúsculas, que antes escapavam do bloqueio;
- durante o bloqueio, resposta igual com senha certa ou errada (só a mensagem de
  bloqueio). CPF sem conta recebe a mesma mensagem de senha errada, sem tentar
  acessar um agente inexistente;
- recuperação de senha com a mesma resposta para e-mail com ou sem conta. O e-mail
  só é enviado se houver conta, depois da resposta. Uma falha é registrada sem
  identificar a conta nem copiar a mensagem de exceção. A gravação restaura o
  controle de acesso mesmo em caso de erro.
  A busca passa a ignorar maiúsculas, como no login. O texto da tela fica no
  componente `login` do tema;
- fim do bloqueio de login quando o administrador troca a senha do usuário.

Arquivo afetado: `Provider.php`.

O submódulo `plugins/MultipleLocalAuth` deve continuar apontando para um commit
oficial sem commits locais. O `update.sh` remove uma aplicação anterior do patch,
atualiza os submódulos e reaplica a customização antes de construir os containers.

Se uma atualização oficial alterar os mesmos trechos, o deploy será interrompido
antes da construção. Nesse caso, revise o novo `Provider.php`, atualize o patch e
teste sua aplicação e reversão antes de executar o deploy novamente.

Não inclua alterações internas do submódulo diretamente no commit do projeto
principal. O arquivo versionado é o patch deste diretório.
