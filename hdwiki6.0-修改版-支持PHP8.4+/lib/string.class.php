<?php
/**
 * HDWiki 字符串处理类
 *
 * PHP 8 兼容改造要点：
 *  1. 原类名 `string` 在 PHP 7+ 是保留字（标量类型名），会导致
 *     "Cannot use 'string' as a class name as it is reserved" 编译期致命错误。
 *     → 重命名为 hstring，全部调用点 string:: 同步改为 hstring::
 *  2. 原 `function string()` 为 PHP4 构造器，改为私有化 __construct（本类为纯静态工具类）
 *  3. hstripslashes() 中的 each() 已在 PHP 8 移除 → 改为 foreach
 *  4. convert_to_unicode() 使用 /e 修饰符（PHP 7 移除）→ 改为 preg_replace_callback
 *  5. filter_expression() 内嵌具名函数在重复调用时会 "Cannot redeclare" → 改为匿名函数
 */

class hstring {

    /**
     * 本类为纯静态工具类，禁止实例化。
     * 原实现是在 string() 构造器里 die()，PHP 8 下不会被自动调用，故显式私有化。
     */
    private function __construct() {
        die("Class hstring can not instantiated!");
    }

    static function substring($str, $start = 0, $limit = 12) {
        if ('gbk' == strtolower(WIKI_CHARSET)) {
            $strlen = strlen($str);
            if ($start >= $strlen) {
                return $str;
            }
            $clen = 0;
            $tmpstr = '';
            for ($i = 0; $i < $strlen; $i++, $clen++) {
                if (ord(substr($str, $i, 1)) > 0xa0) {
                    if ($clen >= $start) {
                        $tmpstr .= substr($str, $i, 2);
                    }
                    $i++;
                } else {
                    if ($clen >= $start) {
                        $tmpstr .= substr($str, $i, 1);
                    }
                }
                if ($clen >= $start + $limit) {
                    break;
                }
            }
            $str = $tmpstr;
        } else {
            $patten = "/[\x01-\x7f]|[\xc2-\xdf][\x80-\xbf]|\xe0[\xa0-\xbf][\x80-\xbf]|[\xe1-\xef][\x80-\xbf][\x80-\xbf]|\xf0[\x90-\xbf][\x80-\xbf][\x80-\xbf]|[\xf1-\xf7][\x80-\xbf][\x80-\xbf][\x80-\xbf]/";
            preg_match_all($patten, $str, $regs);
            $s = '';
            $cnt = count($regs[0]);
            for ($i = $start; $i < $cnt; $i++) {
                $s .= $regs[0][$i];
                if ($i >= $limit) {
                    break;
                }
            }
            $str = $s;
        }
        return $str;
    }

    static function hiconv($str, $to = '', $from = '', $force = false) {
        if (empty($str)) return $str;
        if (!preg_match('/[\x80-\xff]/', $str)) return $str; // 纯 ASCII 无需转换
        if (empty($to)) {
            if ('utf-8' == strtolower(WIKI_CHARSET)) {
                return $str;
            }
            $to = WIKI_CHARSET;
        }
        if (empty($from)) {
            $from = ('gbk' == strtolower($to)) ? 'utf-8' : 'gbk';
        }
        $to = strtolower($to);
        $from = strtolower($from);
        $re = strlen($str) > 6 ? '/([\xe0-\xef][\x80-\xbf]{2}){2}/' : '/[\xe0-\xef][\x80-\xbf]{2}/';
        $isutf8 = preg_match($re, $str);

        if (!$force && $isutf8 && $to == 'utf-8') return $str;
        if (!$force && !$isutf8 && $to == 'gbk') return $str;

        if (function_exists('iconv')) {
            $converted = @iconv($from, $to, $str);
            // iconv 遇非法字节会返回 false，此时保留原文，避免整段内容丢失
            if ($converted !== false) {
                $str = $converted;
            }
        } else {
            require_once(HDWIKI_ROOT . '/lib/Chinese.class.php');
            $ch = new chinese($from, $to);
            if ('utf-8' == $from) {
                $str = addslashes($ch->convert(stripslashes($str)));
            } else {
                $str = $ch->convert($str);
            }
        }
        return $str;
    }

    static function hstrlen($str) {
        if ('gbk' == strtolower(WIKI_CHARSET)) {
            $length = strlen($str);
        } else {
            $length = floor(2 / 3 * strlen($str));
        }
        return $length;
    }

    static function hstrtoupper($str) {
        $restr = '';
        if (is_array($str)) {
            foreach ($str as $key => $val) {
                $str[$key] = hstring::hstrtoupper($val);
            }
            return $str;
        }
        $total = strlen($str);
        for ($i = 0; $i < $total; $i++) {
            $str_acsii_num = ord($str[$i]);
            if ($str_acsii_num >= 97 and $str_acsii_num <= 122) {
                $restr .= chr($str_acsii_num - 32);
            } else {
                $restr .= chr($str_acsii_num);
            }
        }
        return $restr;
    }

    static function hstrtolower($string) {
        if (is_array($string)) {
            foreach ($string as $key => $val) {
                $string[$key] = hstring::hstrtolower($val);
            }
        } else {
            $string = strtolower($string);
        }
        return $string;
    }

    /**
     * 递归 addslashes。
     * 原逻辑依赖 MAGIC_QUOTES_GPC；PHP 8 中 magic quotes 永久关闭，
     * 该常量在入口处被定义为 false，因此此处恒走 addslashes 分支（与 PHP5 默认行为一致）。
     */
    static function haddslashes($string, $force = 0) {
        if (!MAGIC_QUOTES_GPC || $force) {
            if (is_array($string)) {
                foreach ($string as $key => $val) {
                    $string[$key] = hstring::haddslashes($val, $force);
                }
            } else {
                $string = addslashes((string)$string);
            }
        }
        return $string;
    }

    static function hstripslashes($string) {
        if (is_array($string)) {
            // 原实现用 each() 遍历（PHP 8 已移除），语义等价改为 foreach
            foreach ($string as $key => $var) {
                if ($key != 'argc' && $key != 'argv' && (strtoupper($key) != $key || '' . intval($key) == "$key")) {
                    if (is_string($var)) {
                        $string[$key] = stripslashes($var);
                    }
                    if (is_array($var)) {
                        $string[$key] = hstring::hstripslashes($var);
                    }
                }
            }
        } else {
            $string = stripslashes((string)$string);
        }
        return $string;
    }

    static function convercharacter($str) {
        $str = str_replace('\\\r', "", $str);
        $str = str_replace('\\\n', "", $str);
        $str = str_replace('\n', "", $str);
        $str = str_replace('\r', "", $str);
        return $str;
    }

    static function getfirstletter($string) {
        if (WIKI_CHARSET == 'UTF-8') {
            $string = hstring::hiconv($string, 'gbk', 'utf-8');
        }
        $dict = array(
            'a' => 0xB0C4, 'b' => 0xB2C0, 'c' => 0xB4ED, 'd' => 0xB6E9,
            'e' => 0xB7A1, 'f' => 0xB8C0, 'g' => 0xB9FD, 'h' => 0xBBF6,
            'j' => 0xBFA5, 'k' => 0xC0AB, 'l' => 0xC2E7, 'm' => 0xC4C2,
            'n' => 0xC5B5, 'o' => 0xC5BD, 'p' => 0xC6D9, 'q' => 0xC8BA,
            'r' => 0xC8F5, 's' => 0xCBF9, 't' => 0xCDD9, 'w' => 0xCEF3,
            'x' => 0xD1B8, 'y' => 0xD4D0, 'z' => 0xD7F9,
        );
        $letter = substr($string, 0, 1);
        $letter_ord = ord($letter);
        if ($letter_ord >= 176 && $letter_ord <= 215) {
            // 原实现用 '0x'+bin2hex 与数字比较，PHP 8 下行为与 PHP5 一致，
            // 这里改为显式取数值，语义更明确且不依赖版本差异
            $num = hexdec(bin2hex(substr($string, 0, 2)));
            $k = 'a';
            foreach ($dict as $k => $v) {
                if ($v >= $num) break;
            }
            return $k;
        } elseif (($letter_ord > 64 && $letter_ord < 91) || ($letter_ord > 96 && $letter_ord < 123)) {
            return $letter;
        } elseif ($letter >= '0' && $letter <= '9') {
            return $letter;
        } else {
            return '*';
        }
    }

    static function stripspecialcharacter($string) {
        $string = trim($string);
        $string = str_replace("&", "", $string);
        $string = str_replace("\'", "", $string);
        $string = str_replace("'", "", $string);
        $string = str_replace("&amp;amp;", "", $string);
        $string = str_replace("&amp;quot;", "", $string);
        $string = str_replace("\"", "", $string);
        $string = str_replace("&amp;lt;", "", $string);
        $string = str_replace("<", "", $string);
        $string = str_replace("&amp;gt;", "", $string);
        $string = str_replace(">", "", $string);
        $string = str_replace("&amp;nbsp;", "", $string);
        $string = str_replace("\\\r", "", $string);
        $string = str_replace("\\\n", "", $string);
        $string = str_replace("\n", "", $string);
        $string = str_replace("\r", "", $string);
        $string = str_replace('\'', "&#39;", $string);
        $string = nl2br($string);
        return $string;
    }

    static function convert_to_unicode($string) {
        if (WIKI_CHARSET == 'GBK') {
            $string = hstring::hiconv($string, 'utf-8', 'gbk');
        }
        // 原为 preg_replace("...", "' U8'.bin2hex(\"$1\")", ..., /e)，/e 已移除
        $string = preg_replace_callback(
            "/([\xc0-\xff][\x80-\xbf]*)/",
            function ($m) {
                return ' U8' . bin2hex($m[1]);
            },
            hstring::hstrtolower($string)
        );
        if (strlen($string) < 4) {
            $string = ' HDWIKI' . $string;
        }
        return $string;
    }

    static function stripscript($string) {
        $pregfind = array("/<script.*>.*<\/script>/siU", '/on(error|mousewheel|mouseover|click|load|onload|submit|focus|blur|start)="[^"]*"/i');
        $pregreplace = array('', '');
        $string = preg_replace($pregfind, $pregreplace, $string);
        return $string;
    }

    static function filter_expression($html) {
        if (empty($html)) {
            return $html;
        }

        // 原实现在方法体内声明具名函数 mreplace()，属全局函数，
        // 第二次调用 filter_expression() 会触发 "Cannot redeclare" 致命错误。
        // PHP 8 下改为匿名函数，彻底规避。
        $mreplace = function ($matches) {
            return preg_replace(array(
                '|style=\\\?[\'"].+?expression.+?[\'"]|i',
                '|style=\\\?[\'"].+?e\/\*.*?\*\/xpression.+?[\'"]|i',
                '|style=\\\?[\'"].+?ex\/\*.*?\*\/pression.+?[\'"]|i',
                '|style=\\\?[\'"].+?exp\/\*.*?\*\/ression.+?[\'"]|i',
                '|style=\\\?[\'"].+?expr\/\*.*?\*\/ession.+?[\'"]|i',
                '|style=\\\?[\'"].+?expre\/\*.*?\*\/ssion.+?[\'"]|i',
                '|style=\\\?[\'"].+?expres\/\*.*?\*\/sion.+?[\'"]|i',
                '|style=\\\?[\'"].+?express\/\*.*?\*\/ion.+?[\'"]|i',
                '|style=\\\?[\'"].+?expressi\/\*.*?\*\/on.+?[\'"]|i',
                '|style=\\\?[\'"].+?expressio\/\*.*?\*\/n.+?[\'"]|i',
            ), '', $matches[0]);
        };

        return preg_replace_callback(
            '|<\w{1,10}[^>]+?style=[^>]+>|i',
            $mreplace,
            $html
        );
    }
}
