<?php
/* 1. Получаем метафоны */
function do_metaphone1($encoding_mess, $word, $metaphone_len){

    if(mb_strlen($word, $encoding_mess) < $metaphone_len || preg_match('/[\d\+]/', $word)){ // Если слово короткое или содержит цифру или +, то будем искать точное соответствие (в транслите)
        return $word;
    }

    $word_metaphone = metaphone($word, $metaphone_len);

    if(strlen($word_metaphone) < ($metaphone_len-1)){ // Если функция metaphone дала слишком короткую строку-код
        return $word;
    }else{
        return mb_strtolower($word_metaphone, $encoding_mess);
    }

}


/* 2. Транслит (обычный, НЕ псевдо) */
function translit1($value)
{
    $converter = array(
        'а' => 'a',    'б' => 'b',    'в' => 'v',    'г' => 'g',    'д' => 'd',
        'е' => 'e',    'ё' => 'e',    'ж' => 'zh',   'з' => 'z',    'и' => 'i',
        'й' => 'y',    'к' => 'k',    'л' => 'l',    'м' => 'm',    'н' => 'n',
        'о' => 'o',    'п' => 'p',    'р' => 'r',    'с' => 's',    'т' => 't',
        'у' => 'u',    'ф' => 'f',    'х' => 'h',    'ц' => 'c',    'ч' => 'ch',
        'ш' => 'sh',   'щ' => 'sch',  'ь' => '',     'ы' => 'y',    'ъ' => '',
        'э' => 'e',    'ю' => 'yu',   'я' => 'ya',

        'А' => 'A',    'Б' => 'B',    'В' => 'V',    'Г' => 'G',    'Д' => 'D',
        'Е' => 'E',    'Ё' => 'E',    'Ж' => 'Zh',   'З' => 'Z',    'И' => 'I',
        'Й' => 'Y',    'К' => 'K',    'Л' => 'L',    'М' => 'M',    'Н' => 'N',
        'О' => 'O',    'П' => 'P',    'Р' => 'R',    'С' => 'S',    'Т' => 'T',
        'У' => 'U',    'Ф' => 'F',    'Х' => 'H',    'Ц' => 'C',    'Ч' => 'Ch',
        'Ш' => 'Sh',   'Щ' => 'Sch',  'Ь' => '',     'Ы' => 'Y',    'Ъ' => '',
        'Э' => 'E',    'Ю' => 'Yu',   'Я' => 'Ya',
    );

    $value = strtr($value, $converter);
    return $value;
}

/* 3. Определение колировки */
function check_enc($text_html, $enc_Arr){
    $true_encoding = '';

    foreach ($enc_Arr as $encoding){
        if(mb_check_encoding($text_html, $encoding)){
            $true_encoding =  $encoding;
            break;
        }
    }
	
    return $true_encoding;
}

/* 4. Итоговое сообщение об ошибках */
// Функция окончательно проверяет ошибки
function check_ERRORS(){
// На всякий случай, окончательно делаем контроль ошибок
// *************    КОНТРОЛЬ ОШИБОК    (Начало)*****************************************
         if((error_get_last() != '') || (is_array(error_get_last()) && (error_get_last() != array()) )){
             print_r(error_get_last());
             die('<p class="error_mes">Error|Произошла ошибка поиска файлов сайта по искомым выбранным словам.');
         }
// *************    /КОНТРОЛЬ ОШИБОК    (Конец)*****************************************
}


/* 5. Удаление НЕПУСТОГО каталога */
function rrmdir($src) {

    $dir = opendir($src);

    while(false !== ($file = readdir($dir))) {
        if(($file != '.' ) && ( $file != '..' )) {

            $full = $src . '/' . $file;
            if(is_dir($full)) {
                $rez = @rrmdir($full);
                $mess = 'каталога ';
            }else{
                $rez = @unlink($full);
                $mess = 'файла ';
            }
            if(!$rez){
                echo 'Ошибка при удалении '. $mess. $full;
                print_r(error_get_last());
                die();
            }
        }
    }
    closedir($dir);
    rmdir($src);
return true;
}


/* 6. Функция определяет кодировку файла с перечнем файлов сайта и получает массив, состоящий из имен этих файлов */
function get_files_Arr($enc_Arr){
    $str = file_get_contents(PATH_FILE_NAMES_ALL_FILES);

$ENC_FILE_names_all_files = strtolower(check_enc($str, $enc_Arr));

if(!$ENC_FILE_names_all_files){
    $mess = ' Не удалось определить кодировку файла '. PATH_FILE_NAMES_ALL_FILES;
    echo '<p class="error_mes">'. $mess. '</p>';
    file_put_contents(PATH_FILE_NAMES_ERROR, $mess. ' '. date("d.m.Y"). PHP_EOL , FILE_APPEND);
die();
}

$ALL_files_Arr_tmp = explode(PHP_EOL, $str); // Вместо функции file(), т.к. она, вроде бы, работает медленнее
unset($str);

$ALL_files_Arr = array(); // Массив относительных имен файлов
for($i=0; $i < sizeof($ALL_files_Arr_tmp); $i++){
    $elem = trim($ALL_files_Arr_tmp[$i]);

    if($elem){
        $pos = strpos($elem, '|') + 1;
        $key = 1*substr($elem, $pos);
        $ALL_files_Arr[$key] = substr($elem, 0, $pos - 1); // Элемент массива вида: 3 => filename
    }
}
unset($ALL_files_Arr_tmp); // Для экономии памяти

return array($ALL_files_Arr, $ENC_FILE_names_all_files);
}