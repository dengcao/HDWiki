<?php
/**
 * PHP 8 兼容函数层
 *
 * 本文件必须在 hdwiki.class.php 加载早期被引入，
 * 提供 HDWiki 原代码在 PHP 8 下缺失或行为变化的函数。
 *
 * 加载顺序：index.php / install.php → compat.php → 其余业务代码
 */

/**
 * 安全的 unserialize 包装
 *
 * PHP 8 变化：
 *   - unserialize('') 返回 false（PHP 7 也返回 false，但 PHP 8 更严格）
 *   - 后续 array_keys(false) / foreach(false) 会抛 TypeError（PHP 7 只是 warning）
 *   - 非法数据触发 E_NOTICE
 *
 * 本包装在反序列化失败时返回空数组（或指定的默认值），
 * 保证调用方可以安全地做数组操作，与原系统在"数据为空"时的行为一致。
 *
 * @param string $data 原始数据
 * @param mixed $default 失败时的返回值，默认 array()
 * @return mixed
 */
if (!function_exists('hd_unserialize')) {
    function hd_unserialize($data, $default = array()) {
        if ($data === '' || $data === null || $data === false) {
            return is_array($default) ? $default : $default;
        }
        $result = @unserialize($data);
        if ($result === false && $data !== serialize(false)) {
            // 反序列化失败（数据损坏或为空标记）
            return $default;
        }
        return $result;
    }
}

/**
 * 安全的 array_key_first 兼容（PHP 7.3+ 原生支持，此处仅兜底）
 */
if (!function_exists('array_key_first')) {
    function array_key_first($arr) {
        if (!is_array($arr) || empty($arr)) {
            return null;
        }
        return array_keys($arr)[0];
    }
}
