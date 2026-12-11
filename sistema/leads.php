<?php
// ============================================================
// LEADS DO SAAS
// ------------------------------------------------------------
// Contatos deixados por visitantes da landing antes de conhecer
// o produto. Ficam no banco de CONTROLE, nunca no banco de um
// estabelecimento: sao oportunidades comerciais do SaaS.
// ============================================================

if (!function_exists('bb_leads_garantir_tabela')) {
    function bb_leads_garantir_tabela($pdo)
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS saas_leads (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nome VARCHAR(120) NOT NULL,
            email VARCHAR(160) NULL DEFAULT NULL,
            telefone VARCHAR(20) NULL DEFAULT NULL,
            consentimento TINYINT(1) NOT NULL DEFAULT 0,
            consentimento_em DATETIME NOT NULL,
            origem VARCHAR(20) NOT NULL DEFAULT 'landing',
            pagina VARCHAR(255) NULL DEFAULT NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_email (email),
            KEY idx_telefone (telefone),
            KEY idx_criado (criado_em)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

if (!function_exists('bb_lead_texto')) {
    function bb_lead_texto($valor)
    {
        $valor = trim((string) $valor);
        $valor = preg_replace('/\s+/u', ' ', $valor);
        return $valor === null ? '' : $valor;
    }
}

if (!function_exists('bb_lead_telefone_normalizar')) {
    /**
     * Aceita telefone com DDD e, opcionalmente, +55. Devolve o numero
     * formatado para exibicao/busca ou ok=false quando o formato nao serve.
     */
    function bb_lead_telefone_normalizar($telefone)
    {
        $original = trim((string) $telefone);
        if ($original === '') {
            return array('ok' => true, 'valor' => '');
        }

        if (!preg_match('/^[0-9+().\-\s]+$/', $original)) {
            return array('ok' => false, 'valor' => '');
        }

        $digitos = preg_replace('/\D+/', '', $original);
        if (strlen($digitos) === 13 && substr($digitos, 0, 2) === '55') {
            $digitos = substr($digitos, 2);
        } elseif (strlen($digitos) === 12 && substr($digitos, 0, 2) === '55') {
            $digitos = substr($digitos, 2);
        }

        if (strlen($digitos) !== 10 && strlen($digitos) !== 11) {
            return array('ok' => false, 'valor' => '');
        }
        if ($digitos[0] === '0' || $digitos[1] === '0') {
            return array('ok' => false, 'valor' => '');
        }
        if (preg_match('/^(\d)\1+$/', $digitos)) {
            return array('ok' => false, 'valor' => '');
        }

        if (strlen($digitos) === 11) {
            $formatado = '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7);
        } else {
            $formatado = '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6);
        }

        return array('ok' => true, 'valor' => $formatado);
    }
}

if (!function_exists('bb_lead_pagina_segura')) {
    // Guarda apenas o caminho interno de origem, nunca uma URL externa.
    function bb_lead_pagina_segura($valor)
    {
        $valor = trim((string) $valor);
        if ($valor === '') {
            return '';
        }
        $caminho = parse_url($valor, PHP_URL_PATH);
        if (!is_string($caminho) || $caminho === '' || $caminho[0] !== '/' || substr($caminho, 0, 2) === '//') {
            return '';
        }
        $caminho = preg_replace('/[\x00-\x1F\x7F]+/', '', $caminho);
        return substr($caminho, 0, 255);
    }
}

if (!function_exists('bb_lead_validar')) {
    /**
     * Valida e normaliza os dados de um lead.
     * Exige nome, consentimento e ao menos um contato (e-mail ou WhatsApp).
     */
    function bb_lead_validar($dados)
    {
        $dados = is_array($dados) ? $dados : array();
        $nome = bb_lead_texto(isset($dados['nome']) ? $dados['nome'] : '');
        $email = bb_lead_texto(isset($dados['email']) ? $dados['email'] : '');
        $telefoneBruto = bb_lead_texto(isset($dados['telefone']) ? $dados['telefone'] : '');
        $origem = bb_lead_texto(isset($dados['origem']) ? $dados['origem'] : 'landing');
        if ($origem === '') {
            $origem = 'landing';
        }

        $erros = array();

        $tamanhoNome = function_exists('mb_strlen') ? mb_strlen($nome, 'UTF-8') : strlen($nome);
        if ($nome === '') {
            $erros['nome'] = 'Informe seu nome.';
        } elseif ($tamanhoNome < 2) {
            $erros['nome'] = 'Informe um nome com pelo menos 2 caracteres.';
        } elseif ($tamanhoNome > 120) {
            $erros['nome'] = 'O nome deve ter no máximo 120 caracteres.';
        }

        if ($email !== '') {
            $email = function_exists('mb_strtolower') ? mb_strtolower($email, 'UTF-8') : strtolower($email);
            if (strlen($email) > 160 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $erros['email'] = 'Informe um e-mail válido.';
            }
        }

        $telefone = bb_lead_telefone_normalizar($telefoneBruto);
        if (!$telefone['ok']) {
            $erros['telefone'] = 'Informe um WhatsApp válido com DDD.';
        }

        if ($email === '' && $telefone['valor'] === '') {
            $erros['contato'] = 'Informe um WhatsApp ou um e-mail para retorno.';
        }

        $consentimento = isset($dados['consentimento']) ? $dados['consentimento'] : '';
        $consentimento = in_array($consentimento, array(true, 1, '1', 'on', 'sim', 'Sim'), true);
        if (!$consentimento) {
            $erros['consentimento'] = 'É necessário concordar em ser contatado para enviar seus dados.';
        }

        if (!in_array($origem, array('landing', 'sistema'), true)) {
            $erros['origem'] = 'Origem do contato inválida.';
        }

        return array(
            'ok'     => count($erros) === 0,
            'dados'  => array(
                'nome'         => $nome,
                'email'        => $email,
                'telefone'     => $telefone['ok'] ? $telefone['valor'] : '',
                'consentimento' => $consentimento ? 1 : 0,
                'origem'       => $origem,
            ),
            'erros'  => $erros,
        );
    }
}

if (!function_exists('bb_lead_criar')) {
    /**
     * Valida e grava um lead. $contexto pode trazer 'pagina'.
     * Retorna ok, id, lead (dados gravados) e erros por campo.
     */
    function bb_lead_criar($pdo, $dados, $contexto = array())
    {
        if (!($pdo instanceof PDO)) {
            return array('ok' => false, 'id' => 0, 'erros' => array('geral' => 'Banco de dados indisponível.'));
        }

        $validacao = bb_lead_validar($dados);
        if (!$validacao['ok']) {
            return array('ok' => false, 'id' => 0, 'erros' => $validacao['erros']);
        }

        $dados = $validacao['dados'];
        $pagina = bb_lead_pagina_segura(isset($contexto['pagina']) ? $contexto['pagina'] : '');
        if ($pagina === '' && isset($contexto['referer'])) {
            $pagina = bb_lead_pagina_segura($contexto['referer']);
        }
        $agora = date('Y-m-d H:i:s');

        bb_leads_garantir_tabela($pdo);

        $stmt = $pdo->prepare("INSERT INTO saas_leads
            (nome, email, telefone, consentimento, consentimento_em, origem, pagina, criado_em, atualizado_em)
            VALUES (:nome, :email, :telefone, :consentimento, :consentimento_em, :origem, :pagina, :criado_em, :atualizado_em)");
        $stmt->bindValue(':nome', $dados['nome']);
        $stmt->bindValue(':email', $dados['email'] !== '' ? $dados['email'] : null, $dados['email'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':telefone', $dados['telefone'] !== '' ? $dados['telefone'] : null, $dados['telefone'] !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':consentimento', $dados['consentimento'], PDO::PARAM_INT);
        $stmt->bindValue(':consentimento_em', $agora);
        $stmt->bindValue(':origem', $dados['origem']);
        $stmt->bindValue(':pagina', $pagina !== '' ? $pagina : null, $pagina !== '' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $stmt->bindValue(':criado_em', $agora);
        $stmt->bindValue(':atualizado_em', $agora);
        $stmt->execute();

        $id = (int) $pdo->lastInsertId();
        return array(
            'ok'    => true,
            'id'    => $id,
            'lead'  => array_merge($dados, array(
                'id'               => $id,
                'consentimento_em' => $agora,
                'pagina'           => $pagina,
                'criado_em'        => $agora,
            )),
            'erros' => array(),
        );
    }
}

if (!function_exists('bb_leads_buscar')) {
    /**
     * Lista paginada de leads com busca por nome, e-mail ou telefone.
     * A busca por telefone aceita tanto o formato exibido quanto apenas digitos.
     */
    function bb_leads_buscar($pdo, $busca = '', $pagina = 1, $porPagina = 20)
    {
        $busca = substr(trim((string) $busca), 0, 120);
        $pagina = max(1, (int) $pagina);
        $porPagina = max(1, min(100, (int) $porPagina));

        bb_leads_garantir_tabela($pdo);

        $where = '';
        $parametros = array();
        if ($busca !== '') {
            $where = ' WHERE (nome LIKE :busca OR email LIKE :busca OR telefone LIKE :busca';
            $parametros[':busca'] = '%' . $busca . '%';
            $digitos = preg_replace('/\D+/', '', $busca);
            if ($digitos !== '') {
                $where .= " OR REPLACE(REPLACE(REPLACE(REPLACE(telefone, ' ', ''), '(', ''), ')', ''), '-', '') LIKE :digitos";
                $parametros[':digitos'] = '%' . $digitos . '%';
            }
            $where .= ')';
        }

        $contagem = $pdo->prepare('SELECT COUNT(*) FROM saas_leads' . $where);
        foreach ($parametros as $chave => $valor) {
            $contagem->bindValue($chave, $valor);
        }
        $contagem->execute();
        $total = (int) $contagem->fetchColumn();
        $paginas = max(1, (int) ceil($total / $porPagina));
        if ($pagina > $paginas) {
            $pagina = $paginas;
        }
        $offset = ($pagina - 1) * $porPagina;

        $sql = 'SELECT * FROM saas_leads' . $where . ' ORDER BY id DESC LIMIT :limite OFFSET :offset';
        $stmt = $pdo->prepare($sql);
        foreach ($parametros as $chave => $valor) {
            $stmt->bindValue($chave, $valor);
        }
        $stmt->bindValue(':limite', $porPagina, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return array(
            'itens'   => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total'   => $total,
            'pagina'  => $pagina,
            'paginas' => $paginas,
            'porPagina' => $porPagina,
        );
    }
}

if (!function_exists('bb_lead_data_hora')) {
    function bb_lead_data_hora($valor)
    {
        $valor = trim((string) $valor);
        if ($valor === '' || substr($valor, 0, 10) === '0000-00-00') {
            return '—';
        }
        $timestamp = strtotime($valor);
        return $timestamp ? date('d/m/Y H:i', $timestamp) : '—';
    }
}

if (!function_exists('bb_lead_whatsapp_url')) {
    function bb_lead_whatsapp_url($telefone)
    {
        $digitos = preg_replace('/\D+/', '', (string) $telefone);
        if ($digitos === '') {
            return '';
        }
        if (strlen($digitos) === 10 || strlen($digitos) === 11) {
            $digitos = '55' . $digitos;
        }
        return 'https://wa.me/' . $digitos;
    }
}
