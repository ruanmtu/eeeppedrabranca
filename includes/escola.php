<?php
/* ===================================================================================
 *  DADOS DA ESCOLA — tudo o que muda de uma escola para outra fica aqui.
 *  (nome, timbragem dos documentos, contatos, cidade, bairros da cota e site)
 *  Os documentos também podem ser ajustados pela tela Configurações › Documento.
 * =================================================================================== */
const ESCOLA = [
    /* nome curto (títulos das abas, cabeçalho) e nome completo */
    'sigla'      => 'EEEP Antonio Rodrigues',
    'nome'       => 'EEEP Antonio Rodrigues de Oliveira',
    'nome_doc'   => 'EEEP ANTONIO RODRIGUES DE OLIVEIRA',
    /* timbragem dos documentos (no modelo do papel da escola) */
    'crede'      => '14ª Coordenadoria Regional de Desenvolvimento da Educação',
    'secretaria' => 'Secretaria da Educação do Estado do Ceará',
    'inep'       => '23564040',
    /* contatos e endereço (tela de entrada, rodapé e documentos) */
    'endereco'   => 'Av. José Frutuoso da Silva, 312 – Bairro João Pinto – CEP 63630-000',
    'telefone'   => '(88) 3515-2018',
    'email'      => 'antoniorodrigues@escola.ce.gov.br',
    'instagram'  => 'epantoniorodrigues',
    'site'       => '',
    /* cidade: no "Local e data" dos documentos e como cidade padrão do candidato */
    'cidade'     => 'Pedra Branca',
    'uf'         => 'CE',
    /* bairros da cota de residência (região da escola); também editáveis em Configurações */
    'bairros'    => [],
    /* quem assina o resultado (editável em Configurações › Documento) */
    'assinante'  => '',
    'cargo'      => 'Diretor(a)',
];
