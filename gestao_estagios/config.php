<?php
/**
 * ============================================
 * FICHEIRO DE CONFIGURAÇÃO DA BASE DE DADOS
 * ============================================
 * 
 * Este ficheiro contém as configurações para ligar
 * à base de dados MySQL do projeto de gestão de estágios.
 */
 
// ============================================
// CONFIGURAÇÕES DO SERVIDOR
// ============================================
 
define('DB_HOST', 'localhost');           // Servidor da base de dados
define('DB_USER', 'root');                // Utilizador MySQL (padrão no XAMPP)
define('DB_PASS', '');                    // Password (vazia por defeito no XAMPP)
define('DB_NAME', 'gestao_estagios');     // Nome da base de dados
 
// ============================================
// CONFIGURAÇÕES ADICIONAIS
// ============================================
 
// Fuso horário
date_default_timezone_set('Europe/Lisbon');
 
// ============================================
// MODO DEBUG — muda para 0 antes de apresentar ao júri
// Enquanto estiveres a desenvolver mantém a 1
// (com 0 os erros ficam invisíveis → tela branca)
// ============================================
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
function horas_para_texto(float $horas_decimal): string {
 
    $minutos_totais = (int) round($horas_decimal * 60);
 
    $h = intdiv($minutos_totais, 60);   // Parte inteira das horas
    $m = $minutos_totais % 60;           // Minutos restantes
 
    if ($h === 0 && $m === 0) return '0min';
    if ($h === 0) return $m . 'min';
    if ($m === 0) return $h . 'h';
    return $h . 'h ' . str_pad($m, 2, '0', STR_PAD_LEFT) . 'min';
}
?>