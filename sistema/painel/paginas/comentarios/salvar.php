<?php 
require_once("../../../conexao.php");
bb_csrf_check_request();
$tabela = 'comentarios';
if (!bb_tabela_permitida($tabela)) { echo 'Tabela inválida'; exit(); }

$id = $_POST['id'];
$nome = $_POST['nome'];
$texto = $_POST['texto'];
$cliente = @$_POST['cliente'];

if($cliente == 1){
	$ativo = 'Não';
}else{
	$ativo = 'Sim';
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

$caminho = '../../img/comentarios/' .$nome_img;

$imagem_temp = @$_FILES['foto']['tmp_name']; 

if(@$_FILES['foto']['name'] != ""){
	$ext = pathinfo($nome_img, PATHINFO_EXTENSION);   
	if($ext == 'png' or $ext == 'jpg' or $ext == 'jpeg' or $ext == 'gif'){ 
	
			//EXCLUO A FOTO ANTERIOR
			if($foto != "sem-foto.jpg"){
				@unlink('../../img/comentarios/'.$foto);
			}

			$foto = $nome_img;
		
		bb_imagem_salvar_upload($imagem_temp, $caminho, 800);
	}else{
		echo 'Extensão de Imagem não permitida!';
		exit();
	}
}




if($id == ""){
	$segmento_texto = (isset($segmento) && $segmento == 'salao') ? 'salao' : 'barbearia';
	$query = $pdo->prepare("INSERT INTO $tabela SET nome = :nome, texto = :texto, ativo = :ativo, foto = :foto, segmento = :segmento_texto");
$query->bindValue(':ativo', $ativo);
$query->bindValue(':foto', $foto);
$query->bindValue(':segmento_texto', $segmento_texto);
}else{
	$query = $pdo->prepare("UPDATE $tabela SET nome = :nome, texto = :texto, foto = :foto WHERE id = :id");
$query->bindValue(':foto', $foto);
$query->bindValue(':id', $id);
}

$query->bindValue(":nome", "$nome");
$query->bindValue(":texto", "$texto");
$query->execute();

echo 'Salvo com Sucesso';
 ?>