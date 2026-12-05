<?php
class Partida
{
    public static function caminho($id)
    {
        $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$id);
        return PARTIDAS_DIR . $id . '.json';
    }

    public static function carregar($id)
    {
        $arq = self::caminho($id);
        if (!is_file($arq)) return null;
        return json_decode(file_get_contents($arq), true);
    }

    public static function salvar($id, array $dados)
    {
        $json = json_encode($dados, JSON_UNESCAPED_UNICODE);
        return file_put_contents(self::caminho($id), $json) !== false;
    }

    public static function criar($id, array $dados)
    {
        if (is_file(self::caminho($id))) return false;
        return self::salvar($id, $dados);
    }

    public static function verificar($id, $timestamp = 0)
    {
        $arq = self::caminho($id);
        if (!is_file($arq)) return ['existe' => false, 'atualizada' => false];
        $mtime = filemtime($arq);
        return [
            'existe'     => true,
            'atualizada' => $mtime > (int)$timestamp,
            'timestamp'  => $mtime,
        ];
    }
}