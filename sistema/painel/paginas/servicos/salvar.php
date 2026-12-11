<?php 
require_once("../../../conexao.php");
bb_csrf_check_request();
$tabela = 'servicos';
if (!bb_tabela_permitida($tabela)) { echo 'Tabela inválida'; exit(); }

$id = $_POST['id'];
$nome = $_POST['nome'];
$valor = $_POST['valor'];
$valor = str_replace(',', '.', $valor);
$comissao = $_POST['comissao'];
$comissao = str_replace(',', '.', $comissao);
$comissao = str_replace('%', '', $comissao);

$dias_retorno = $_POST['dias_retorno'];
$categoria = $_POST['categoria'];

if($categoria == 0){
	echo 'Cadastre uma Categoria de Serviços para o Serviço';
	exit();
}

//validar nome
$query = $pdo->prepare("SELECT * from $tabela where nome = :nome");
$query->bindValue(':nome', $nome);
$query->execute();
$res = $query->fetchAll(PDO::FETCH_ASSOC);
if(@count($res) > 0 and $id != $res[0]['id']){
	echo 'Nome já Cadastrado, escolha outro!!';
	exit();
}





//validar troca da foto
$query = $pdo->prepare("SELECT * FROM $tabela where id = :id");
$query->bindValue(':id', $id);
$query->execute();
$res = $query->fetchAll(PDO::FETCH_ASSOC);
$total_reg = @count($res);
if($total_reg > 0){
	$foto = $res[0]['foto'];
}else{
	$foto = 'sem-foto.jpg';
}


//SCRIPT PARA SUBIR FOTO NO SERVIDOR
$nome_img = date('d-m-Y H:i:s') .'-'.@$_FILES['foto']['name'];
$nome_img = preg_replace('/[ :]+/' , '-' , $nome_img);

$caminho = '../../img/servicos/' .$nome_img;

$imagem_temp = @$_FILES['foto']['tmp_name']; 

if(@$_FILES['foto']['name'] != ""){
	$erro_img = bb_imagem_upload_valida($_FILES['foto']);
	if ($erro_img !== '') { echo $erro_img; exit(); }

	//EXCLUO A FOTO ANTERIOR
	if($foto != "sem-foto.jpg"){
		@unlink('../../img/servicos/'.$foto);
	}

	$foto = $nome_img;

	bb_imagem_salvar_upload($imagem_temp, $caminho, 1200);
}




if($id == ""){
	$segmento_texto = (isset($segmento) && $segmento == 'salao') ? 'salao' : 'barbearia';
	$query = $pdo->prepare("INSERT INTO $tabela SET nome = :nome, categoria = :categoria, valor = :valor, dias_retorno = :dias_retorno, ativo = 'Sim', foto = :foto, comissao = :comissao, segmento = :segmento_texto");
$query->bindValue(':categoria', $categoria);
$query->bindValue(':dias_retorno', $dias_retorno);
$query->bindValue(':foto', $foto);
$query->bindValue(':segmento_texto', $segmento_texto);
}else{
	$query = $pdo->prepare("UPDATE $tabela SET nome = :nome, categoria = :categoria, valor = :valor, dias_retorno = :dias_retorno, foto = :foto, comissao = :comissao WHERE id = :id");
$query->bindValue(':categoria', $categoria);
$query->bindValue(':dias_retorno', $dias_retorno);
$query->bindValue(':foto', $foto);
$query->bindValue(':id', $id);
}

$query->bindValue(":nome", "$nome");
$query->bindValue(":valor", "$valor");
$query->bindValue(":comissao", "$comissao");
$query->execute();

echo 'Salvo com Sucesso';
 ?>