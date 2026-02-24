<?php

mb_internal_encoding("utf-8");
$internal_enc = mb_internal_encoding();
mb_regex_encoding($internal_enc);


// 0. Задаем значения опасных параметров по умолчанию (для начала)
$max_keywords_LEN = 0; $reg_keywords = ''; $message_to_user = ''; $ru_dic_FILE_NAME_sorted= ''; $ru_aff_FILE_NAME = '3'; $ru_aff_Arr = ''; $ALL_words = ''; $predlogi_final_PATH = ''; $ru_alfabet = ''; $ru_dic_marks_levels_Arr = ''; $enc_Arr = array();

// 1. Задаваемые параметры/функции
require __DIR__ . '/parametrs.php'; // Здесь параметрам даются целевые значения
require __DIR__ . '/common_functions.php';


$t0 = microtime(true);

header('Content-type: text/html; charset=utf-8');

// Кнопка запроса очередной порции ссылок
$INPUT_next_links = '<input src="/LOCAL_only/REDACTOR/img/arrow_right.png" style="background-image: none; margin: 10px 0 0 25px; display: block; vertical-align: top; width: 30px;" onclick="show_links_in_POPUP(\'links\')" class="buttons_REDACTOR next_links" title="Показать еще '. $links_NUM_max_output .' ссылок" type="image" />';

/* 2. **********************    POST  (Начало)  ***************************/
// 2.1 find_keywords
if(isset($_POST['find_keywords'])){ // Поиск по искомым словам (быть может, с учетом логического выражения)
    // 2.1.1. Проверяем входные данные
    if(mb_strlen($_POST['find_keywords'], $internal_enc) > $max_keywords_LEN){
        die('<p class="error_mes">Слишком длинный список (логическое выражение) искомых слов ('. mb_strlen($_POST['find_keywords'], $internal_enc).' символов). А допускается не более '. $max_keywords_LEN. ' символов.</p>');
    }

    if($_POST['find_keywords'] == ''){
        die('<p class="error_mes">искомые слова не заданы. Для поиска по искомым словам следует задать их. Можно использовать логическое выражение на основе  искомых слов.</p>');
    }

    $keywords = trim($_POST['find_keywords']); // искомые слова (логическое выражение с кл. словами)
    $keywords = mb_strtolower($keywords, $internal_enc);

// 2.1.2. Проверяем, нет ли среди искомых слов предлогов, местоимений и пр. Если есть - удаляем их и сообщаем клиенту
    $keywords_Arr = preg_split('|\s+|', $keywords);
// 2.1.3. Берем практически все известные предлоги, частицы, союзы, междометия, местоимения русского языка из ОНОНЧАТЕЛЬНОГО файла
    $predlogi_Arr = file($predlogi_final_PATH);

    $i_ili_Arr = array('и', 'или');

    $keywords_predlogi_Arr = array_filter($predlogi_Arr, function ($el) use ($keywords_Arr, $i_ili_Arr){ // Эти слова есть в файле предлогов, местоимений и пр.
        $el = trim($el);
        return in_array($el, $keywords_Arr) && !in_array($el, $i_ili_Arr);
    });

    $keywords_predlogi_Arr = array_map('trim', $keywords_predlogi_Arr);

    if(sizeof($keywords_predlogi_Arr) > 0){
        $output = '<p>Многие предлоги, местоимения, союзы, частицы русского языка исключаются из состава искомых слов и не участвуют в поиске. Эти слова НЕ были включены в состав поисковых искомых слов: <span style="font-weight: bold; background-color: #FBE2B4">'. implode(', ', $keywords_predlogi_Arr) .'</span>.</p>';
        echo $output;
    }

    $keywords_Arr = array_diff($keywords_Arr, $keywords_predlogi_Arr); // Массив кл. слов без предлогов, местоимений и т.д.
    $keywords_Arr = array_map('trim', $keywords_Arr);

    $keywords = implode(' ', $keywords_Arr);

// 2.1.4. Запускаем поиск по искомым (ключевым) словам
    find_keywords($keywords, $internal_enc, $reg_keywords, $message_to_user, $min_WORD_len, $metaphone_len, $path_DIR_name, $file_finded_FILES_name, $links_NUM_max_output, $INPUT_next_links, $ru_aff_FILE_NAME, $ru_dic_FILE_NAME, $ru_dic_FILE_NAME_sorted, $ru_aff_Arr, $ALL_words, $t0, $ru_dic_FILE_marks, $ru_alfabet, $ru_dic_marks_levels_Arr, $enc_Arr);

check_ERRORS();
die();
}
// 2.2. ask_keyword_links
if(isset($_POST['ask_keyword_links'])){ // Поиск по искомым словам (быть может, с учетом логического выражения)

    // 2.2.1. Проверяем входные данные
    if(!is_numeric($_POST['ask_keyword_links'])){
        die('<p class="error_mes">Запрос на показ дополнительных ссылок на файлы сайта, содержащие заданные искомые слова, содержит недопустимые символы.'. '</p>');
    }

    $link_last_num = $_POST['ask_keyword_links']; // Будем брать из файла ссылки, начиная с этого номера

    $file_names_Arr = ask_keyword_links($file_finded_FILES_name, $link_last_num, $links_NUM_max_output);

    $file_names_Arr = array_map(function ($el){
        $href = str_replace('\\', '/', $el);
        return '<li>'. '<a class="files" href="'. $href. '" title="Открыть в новой вкладке" target="_blank">'. $href. '</a></li>';
    }, $file_names_Arr); // Превращаем массив имен файлов в массив тегов <li>...</li> с соответствующими ссылками внутри них

    $str =  implode('', $file_names_Arr);

    if($str){
        echo $str;
    }else{
        echo '<p class="error_mes">Больше нет файлов, соответствующих указанным искомым словам.</p>';
    }
check_ERRORS();
die();
}
// 2.3. link_description
if(isset($_POST['link_description'])){
// Получение описания (части содержимого) файла по искомым словам (быть может, с учетом логического выражения) - для подсказок

    $file_name_REL = preg_replace('|[^'. $ru_alfabet .'a-z0-9!~\?_/\\\.-]|i', '', $_POST['link_description']); // В utf-8

// 2.4. Определяем кодировку файла с перечнем файлов сайта и получаем массив, состоящий из имен этих файлов
    $rez_Arr = get_files_Arr($enc_Arr);
//    $ALL_files_Arr = $rez_Arr[0];
    $ENC_FILE_names_all_files = $rez_Arr[1];

    // Актуально, когда в имени файла содержится, например, кириллица
    $file_name_REL_encoded = ($ENC_FILE_names_all_files === $internal_enc) ? $file_name_REL : mb_convert_encoding($file_name_REL, $ENC_FILE_names_all_files, $internal_enc);


    $file_name_ABS = realpath($_SERVER['DOCUMENT_ROOT']. $file_name_REL_encoded);

// 2.5. Пытаемся читать содержимое тега <description />. Если такого тега нет, то берем начальную часть файла, за исключением тегов
    if($file_name_ABS){ // Если такой файл существует
        $file_str = file_get_contents($file_name_ABS, null, null, 0, 10000);

        $true_encoding = check_enc($file_str, $enc_Arr);
        if(!$true_encoding){
            die('Не удалось определить кодировку этого файла');
        }elseif(strtolower($true_encoding) !== strtolower($internal_enc)){
            $file_str = mb_convert_encoding($file_str, $internal_enc, $true_encoding);
        }

        preg_match('~<meta\s+name\s*=\s*(?:\'|")(?:description|DESCRIPTION)(?:\'|")([^>]*)/?>~', $file_str, $matches);
// Доделать, с учетом возможного разного порядка description и content todo  +++
        $description = sizeof($matches) > 1 ? $matches[1] : null;

        if($description){
            $content = preg_match('~content\s*=\s*(?:\'|")([^\'"]*)(?:\'|")~', $description, $matches);
            $description = sizeof($matches) > 1 ? $matches[1] : null;
        }

        if($description){
            echo $description;
        }else{ // Если нет метатега <description ... /> или он - пустой (без контента), тогда
            $file_str = preg_replace('~<\?[\s\S]*?\?>|<\?[\s\S]*~', ' ', $file_str); // Удаляем все теги PHP.
            $file_str = preg_replace('~<head[^>]*>(?:[\s\S]*?)</head>~', '', $file_str); // берем начальную часть файла, за исключением раздела <head>
            $file_str = preg_replace('~<[^>]*?>~', ' ', $file_str); // Вырезаем все теги, DOCTYPE и комментарии
            $file_str = preg_replace('~\s+~', ' ', $file_str);
            echo substr($file_str, 0, 3000);
        }

    }else{
        echo 'Ошибка! Похоже, файл <span style="font-weight: bold">'. $file_name_REL . '</span> отсутствует. Поэтому невозможно получить его описание.';
    }
check_ERRORS();
die();
}


/***************************    /POST  (Конец)  ***************************/


/***************      ФУНКЦИИ      **************************/


function ask_keyword_links($file_finded_FILES_name, $link_last_num, $links_NUM_max_output){

    $file_names_Arr = array();

    $input = fopen($file_finded_FILES_name, 'r');
    if($input === false){
        die('<p class="error_mes">Невозможно открыть файл с перечнем имен файлов сайта и их индексами ('. $file_finded_FILES_name. ')</p>');
    }

$i = 0;
    while (($buffer = fgets($input)) !== false){
        if($i++ < $link_last_num){
            continue;
        }

        if($i <= $link_last_num + $links_NUM_max_output){
            $file_names_Arr[] = trim($buffer);
        }else{
            break;
        }

    }
    fclose($input);
return $file_names_Arr;
}


// Функция делает поиск по искомым словам, в т.ч., с учетом искомого логического выражения (для этого файлы сайта ДОЛЖНЫ БЫТЬ заранее проиндексированы)
function find_keywords($keywords, $internal_enc, $reg_keywords, $message_to_user, $min_WORD_len, $metaphone_len, $path_DIR_name, $file_finded_FILES_name, $links_NUM_max_output, $INPUT_next_links, $ru_aff_FILE_NAME, $ru_dic_FILE_NAME, $ru_dic_FILE_NAME_sorted, $ru_aff_Arr, $ALL_words, $t0, $ru_dic_FILE_marks, $ru_alfabet, $ru_dic_marks_levels_Arr, $enc_Arr){


// 0. Проверяем искомые слова (кл. выражение)
if(preg_match($reg_keywords, $keywords, $matches)){ // Если обнаружится недопустимый символ
    die('<p class="error_mes">В искомых словах присутствует недопустимый символ: '. implode(' ', $matches).'</p>');
}

if(substr_count($keywords, '(', 0) !== substr_count($keywords, ')', 0)){
    die('<p class="error_mes">К искомых словах число открывающих скобок "(" равно '. substr_count($keywords, '(', 0). '; это не совпадает с числом закрывающих скобок ")", равным '.substr_count($keywords, ')', 0).'.</p>');
}


// 1. Нормализуем искомые слова (логическое выражение)
$keywords = preg_replace('/\(\s+/', '(', $keywords); // ( слово  ->  (слово
$keywords = preg_replace('/\s+\)/', ')', $keywords); // слово )  ->   слово)

$keywords = preg_replace('/\s+и\s+/', '&&', $keywords); // и -> &&
$keywords = preg_replace('/\(и\s+/', '(&&', $keywords);
$keywords = preg_replace('/\s+и\)/', '&&)', $keywords);

$keywords = preg_replace('/\s+или\s+/', '||', $keywords); // или -> ||
$keywords = preg_replace('/\(или\s+/', '(||', $keywords);
$keywords = preg_replace('/\s+или\)/', '||)', $keywords);


    $keywords1 = preg_replace('/\s+/', '', $keywords); // Временно удаляем все пробелы
    preg_match_all('/([&\|]{3,})/', $keywords1, $matches); // Нельзя &||  ||&&  и т.д.
    if(sizeof($matches[0]) > 0){ // Нельзя &&&, &&&&, ||| и т.д.
        die('<p class="error_mes">искомые слова содержат недопустимые последовательности символов: <b>'. implode(', ', $matches[0]). '</b>. Вместо "&&" в искомых словах может фигурировать "и", а вместо "||" - "или".</p>');
    }
    preg_match_all('/([^&]&[^&])|([^\|]\|[^\|])/', $keywords1, $matches);
    if(sizeof($matches[0]) > 0){ // Нельзя & или | одиночно. Допускаются только двойные: && или ||
        die('<p class="error_mes">искомые слова содержат одиночные символы: <b>&</b> или <b>|</b>. Это недопустимо.</p>');
    }

$keywords = preg_replace('/\s*&+\s*&+\s*/', '&&', $keywords);
$keywords = preg_replace('/\s*\|+\s*\|+\s*/', '||', $keywords);
$keywords = preg_replace('/\s+/', '&&', $keywords); // Все пробелы заменяем на &&

preg_match_all('/(\([&\|]+)|([&\|]+\))|(&\|)|(\|&)|(&{3,})|(\|{3,})/', $keywords, $matches, PREG_PATTERN_ORDER);
if(sizeof($matches[0]) > 0){ // Нельзя (&&  ||)  &&)  ||)
//    print_r($matches);
    die('<p class="error_mes">искомые слова содержат недопустимые последовательности символов: <b>'. implode(', ', $matches[0]). '</b>. Вместо "&&" в искомых словах может фигурировать "и", а вместо "||" - "или".</p>');
}
// Итак, получено логическое выражение вида слово1&&(слово2||слово3)

$special_symb_Arr = array('&&', '||', '(', ')', 1);

// Добавляем пробелы перед и после &&  ||  (  )
for($i=0; $i < sizeof($special_symb_Arr); $i++){
    $keywords = str_replace($special_symb_Arr[$i], ' '. $special_symb_Arr[$i]. ' ', $keywords);
}
$keywords = trim(preg_replace('/\s+/', ' ', $keywords)); // Оставляем только по одному пробелу

$keywords_Arr = explode(' ', $keywords);

if(!is_dir($path_DIR_name)){
    die('<p>Похоже, индексация СОДЕРЖИМОГО файлов сайта еще не была проведена. Т.к. отсутствует каталог '. str_replace('\\', '/', $path_DIR_name). '</p><p>Для реализации поиска следует сделать индексирование СОДЕРЖИМОГО файлов сайта.</p>');
}

echo '1: '. (microtime(true) - $t0). '<br>';

// 2. *************   НЕЧЕТКИЙ ПОИСК   *****************
$fuzzy = $_POST['fuzzy'];

if($fuzzy === '1'){ // Если включен НЕчеткий поиск
// К каждому искомому слову добавляем слова с другими окончаниями (при наличии), согласно словаря русск. языка

define('flag_perfom_working', 1);

// 2.1. Массив всевозможных окончаний русск. яз.
    $ru_aff_Arr = array_map(function ($elem){
        return preg_split('|\s+|', $elem, -1, PREG_SPLIT_NO_EMPTY);
    }, file($ru_aff_FILE_NAME));

// 2.2. Берем все слова русск. яз. из словаря (браузера Firefox 36)
    $ALL_words = file_get_contents($ru_dic_FILE_NAME); // Все слова русск. яз. в начальной форме (в именит. падеже, неопред. форма глагола и т.п.)



require __DIR__ . '/FUZZY/keywords_FINDER_fuzzy.php';

// 2.3. Для каждого искомого слова из массива кл. слов запускаем процедуру поиска близких слов (с разными окончаниями)
$words_to_find_Arr = array();
    for($j=0; $j < sizeof($keywords_Arr); $j++){

        if(in_array($keywords_Arr[$j], $special_symb_Arr)){
            $words_to_find_Arr[] = $keywords_Arr[$j];
            continue;
        }

         $rez_Arr = check_WORD_in_DIC($ru_aff_Arr, $ALL_words, $ru_alfabet, $ru_dic_marks_levels_Arr, $internal_enc, $keywords_Arr[$j], $ru_dic_FILE_marks);
         $rez_str = '( '. implode(' || ', $rez_Arr). ' )';
         $rez_Arr = explode(' ', $rez_str);

         $words_to_find_Arr = array_merge($words_to_find_Arr, $rez_Arr);
    }
    $keywords_Arr = $words_to_find_Arr;
}

echo '2: '.  (microtime(true) - $t0). '<br>';


// 3. Проверяем корректность полученного логического выражения, временно заменив все кл. слова (метафоны) на 1 (true)
$rez_Arr = check_keywords($keywords_Arr, $special_symb_Arr, $message_to_user, 1);

if($rez_Arr[0] === -1 || $rez_Arr[1] !== true){
    die('<p class="error_mes">Ошибка: выражение с искомыми словами составлено некорректно, функция eval() не может его оценить.</p>');
}

echo '3: '.  (microtime(true) - $t0). '<br>';

// 4. Превращаем искомые слова в метафоны
// Иначе - заменяем слова на 1 (чтобы они не приводили логическое выражение в false). Символы && || (  )  1  оставляем, как есть
$keywords_Arr = array_map('translit1', $keywords_Arr); // В транслит, чтобы можно было применить функцию metaphone()

$keywords_Arr = array_map(function ($el) use ($min_WORD_len, $special_symb_Arr, $internal_enc, $metaphone_len) {
    if(in_array($el, $special_symb_Arr, true)){ // Для && || (  )  1
        return $el;
    }

    return (mb_strlen($el) >= $min_WORD_len ? do_metaphone1($internal_enc, $el, $metaphone_len) : 1); // Заменяем короткие слова в логич. выражении на 1 (true)
}, $keywords_Arr);



echo '4: '.  (microtime(true) - $t0). '<br>';
// 5. Создаем массив, соответствующий искомому логическому выражению, но где ВСЕ оставш. кл. слова (временно) заменены на 0 (false)
$keywords_FALSE_Arr = array_map(function ($el) use ($min_WORD_len, $special_symb_Arr, $internal_enc, $metaphone_len) {
    if(in_array($el, $special_symb_Arr, true)){ // Для && || (  )  1
        return $el;
    }

    return ($el === 1) ? 1 : 0; // Заменяем все оставшиеся слова на 0 (false). Кроме тех, к-рые установлены равными 1
}, $keywords_Arr);
/*  Для примера поискового логического выражения "время и каталог или мир до" (скобки не использовались) - вот примерный вид массива $keywords_Arr :
        Array
        (
            [0] => frmy
            [1] => &&
            [2] => ktlk
            [3] => ||
            [4] => mir
            [5] => &&
            [6] => 1
        )
*/

echo '5: '.  (microtime(true) - $t0). '<br>';

// 6. Делаем поиск каждого метафона в каталоге metaphones (среди многочисленных файлов 1.txt)
$indexes_Arr = array(); // Массив строк (взятых из индексных файлов, по одной для каждого слова), 2 начальных символа которых соответствуют последним двум символам метафона.
// Например, для слова "время" (и также "фремя") метафон будет: "frmy". Элемент массива - строка. Ее примерный вид:  my|;9;10;34;48;50;223;296;323;334;414;439;
// Эти цифры являются индексами файлов сайта (см. файл files.txt). Именно в этих файлах присутствует слово "время"

for($i=0; $i < sizeof($keywords_Arr); $i++){
    if(in_array($keywords_FALSE_Arr[$i], $special_symb_Arr, true)){
        continue; // символы типа && || (  ), а также 1 - не ищем
    }
// 6.1. Создаем путь к файлу 1.txt из каталога metaphones
    $str_to_DIRS = substr($keywords_Arr[$i], 0, -2);
    $str_to_FILE = substr($keywords_Arr[$i], -2);

    $path = realpath($path_DIR_name. '/' .implode('/', str_split($str_to_DIRS)). '/1.txt');

    if(!file_exists($path)){ // Если такого файла нет, значит, такого метафона нет в индексных файлах
        $keywords_FALSE_Arr[$i] = 0;
        continue;
    }else{ // Если такой файл есть
        $file_Arr = explode(PHP_EOL, file_get_contents($path));
// 6.2. Берем только тот элемент массива, который совпадает с 2-мя последними символами метафона
        $elem_Arr = array_filter($file_Arr, function ($el) use ($str_to_FILE){
            return substr($el, 0, 2) === $str_to_FILE;
        });

        if(sizeof($elem_Arr) > 1){
            die('<p class="error_mes">Похоже, ранее произошла ошибка индексирования: в файле '. $path. ' присутствуе БОЛЕЕ ОДНОЙ строки, начинающейся на "'. $str_to_FILE.'. А должно быть НЕ БОЛЕЕ одной строки. Следует исправить программу, при помощи которой ранее производилось индексирование файлов сайта.</p>');
        }elseif(sizeof($elem_Arr) === 0){ // Значит, нет индексов, соответствующих данному метафону
            $keywords_FALSE_Arr[$i] = 0;
        }else{ // Если в индексном файле ровно 1 строчка
            $elem_Arr = array_values($elem_Arr); // Чтобы начальный индекс массива стал равным 0
            $indexes_Arr[$keywords_Arr[$i]] = explode(';', $elem_Arr[0]);
        }

// 6.3. И сразу проверяем, а вдруг при других метафонах, (пока) равных 0, логическое выражение уже будет равно true (это значит, что оно удовлетворяется и дальше можно не искать). Актуально для сложных логических выражений
        $rez_Arr = check_keywords($keywords_FALSE_Arr, $special_symb_Arr, $message_to_user, 0);

        if($rez_Arr[0] === -1){
            die('<p class="error_mes">Ошибка: выражение с искомыми словами составлено некорректно, функция eval() не может его оценить. Проблема возникла на слове '. $keywords_Arr[$i]. '</p>');
        }
        if($rez_Arr[1]){ // Если логическое выраж. уже равно true, значит, оно удовлетворяется и дальнейший поиск можно не делать (чтобы снизить время поиска)
            // Доделать todo +++
        }
    }

}

echo '6: '. (microtime(true) - $t0). '<br>';

// 7. Определяем минимальный и максимальный индексы файлов (из состава приведенных в files.txt), исходя из множеств индексов для каждого из искомых искомых слов (содержащихся в файлах 1.txt)
$index_MIN = PHP_INT_MAX; $index_MAX = 0; // Для начала
foreach($indexes_Arr as $item){

    $key = array_search($item, $indexes_Arr);

    $item = array_filter($item, function ($el){
        return is_numeric(trim($el));
    });

    $tmp = min($item);
    if($tmp < $index_MIN){
        $index_MIN = $tmp; // Минимальный индекс среди всех множеств индексов искомых слов (т.е. для всех искомых метафонов)
    }
    $tmp = max($item);
    if($tmp > $index_MAX){
        $index_MAX = $tmp; // Максимальный индекс
    }
$indexes_Arr[$key] = $item; // И, попутно, обновляем массив, убирая из его элементов нечисловые (в т.ч. пустые) значения
}

echo '7: '. (microtime(true) - $t0). '<br>';

// 8. Определяем такие индексы, что в соответствующих им файлах сайта СОДЕРЖИТСЯ искомое искомое слово (последняя часть метафона к-рого присутствует в одном из индексных файлов 1.txt)
$TRUE_indexes_Arr = array(); // В этот массив будут собираться индексы файлов сайта, содержимое которых соответствует логическому выражению из метафонов искомых искомых слов
for($index = $index_MIN; $index <= $index_MAX; $index++){ // По каждому найденному индексу искомых слов (от мин. до макс.)
    $keywords_Arr_TMP = array();
    for($j=0; $j < sizeof($keywords_Arr); $j++){ // По массиву составных частей логического выражения искомых слов (т.е. по искомым словам и их разным формам)

        if(in_array($keywords_Arr[$j], $special_symb_Arr, true)){ // Пропускаем такие элементы, как &&  || (  )  1
            $keywords_Arr_TMP[$j] = $keywords_Arr[$j];
            continue;
        }

        if(!isset($indexes_Arr[$keywords_Arr[$j]])){ // Если такого метафона нет, нет и его индексов
            $keywords_Arr_TMP[$j] = 0;
            continue;
        }

        if(in_array($index, $indexes_Arr[$keywords_Arr[$j]], false)){ // false, т.к. нужно НЕстрогое соответствие. Т.к. $index - целое число; а $indexes_Arr[$keywords_Arr[$j]] - строка (ибо она получена из файла files.txt)

            // Если данный индекс присутствует в массиве индексов (полученном из соотв. индексного файла 1.txt) для искомого слова (точнее, метафона),
            $keywords_Arr_TMP[$j] = 1; // то, значит, это искомое слово СОДЕРЖИТСЯ в файле (сайта), к-рому присвоен этот индекс
        }else{
            $keywords_Arr_TMP[$j] = 0;
        }
    }
// Логическое выражение, с учетом присутствия/отсутствия искомых слов (в смысле функции metaphone()) в файле сайта, имеющем индекс $index
$bool_expression = implode(' ', $keywords_Arr_TMP);

$rez_Arr = eval_keywords($bool_expression, ''); // Оцениваем его (т.е. для каждого из подходящих индексов)

    if($rez_Arr[0] === -1){
        die('<p class="error_mes">Ошибка: выражение с искомыми словами составлено некорректно, функция eval() не может его оценить. Проблема возникла на выражении '. $bool_expression.' Вот исходное выражение в метафонах: '. implode(' ', $keywords_Arr). '</p>');
    }
    if($rez_Arr[1]){ // Если оценка логич. выраж. дала true, т.е. метафоны искомых слов удовлетворяют этому выражению
        $TRUE_indexes_Arr[] = $index; // Тогда собираем такие индексы в массив (потом для них будут получены соответствующим им имена файлов)
    }

}

echo '8: '. (microtime(true) - $t0). '<br>';

// 9. Теперь на основе полученных индексов нужно получить имена файлов (из files.txt)
$TRUE_indexes_Arr_SIZE = sizeof($TRUE_indexes_Arr);

    if(!$TRUE_indexes_Arr_SIZE){ // Если ни один индекс не соответствует (логическому) искомому выражению
        die('<p class="error_mes">Данные искомые слова не обнаружены ни в одном из индексированных файлов.</p>');
    }

/* РАБОТАЕТ, НО В 30 РАЗ МЕДЛЕННЕЕ, ПО СРАВНЕНИЮ - ЕСЛИ  ИСПОЛЬЗОВАТЬ МАССИВ
$i_begin = 0;
$input = fopen(PATH_FILE_NAMES_ALL_FILES, 'r');
if($input === false){
    die('<p class="error_mes">Невозможно открыть файл с перечнем имен файлов сайта и их индексами ('. PATH_FILE_NAMES_ALL_FILES. ')</p>');
    }

$file_names_Arr = array(); // Массив имен целевых (искомых) файлов

while (($buffer = fgets($input)) !== false) {  // Читаем файл files.txt построчно

    for($i = $i_begin; $i < $TRUE_indexes_Arr_SIZE; $i++){
        $pos = strpos($buffer, '|');
        $TRUE_index = $TRUE_indexes_Arr[$i];

        if(1*trim(substr($buffer, $pos+1)) !== 1*$TRUE_index){ // Если индексы не совпадают
            continue;
        }else{
            $file_names_Arr[] = substr($buffer, 0, $pos);
            $i_begin = $i; // Следующее начало цикла for начинаем не с 0, а с $i, на котором окончился предыдущий цикл for (т.к. предущие значения $i уже нет смысла использовать). Для экономии времени.
// НЕ может быть разных файлов с одинаковым индексом. Поэтому, если уж нашли файл с таким индексом, больше не будет (НЕ ДОЛЖНО БЫТЬ)
            break;
        }
    }
}
fclose($input); */

$file_names_Arr = array(); // Массив имен целевых (искомых) файлов, соответствующие найденным индексам

$ALL_files = file_get_contents(PATH_FILE_NAMES_ALL_FILES); // Для очень больших файлов - доделать обработку по частям todo +++
$ALL_files_txt_Arr = explode(PHP_EOL, $ALL_files); // Массив всех файлов сайта с индексами (строчки вида filename|index )
unset($ALL_files);

$ALL_files_Arr = array();
for($i=0; $i < sizeof($ALL_files_txt_Arr); $i++){
    $x_Arr = explode('|', $ALL_files_txt_Arr[$i]);

    if($x_Arr[0]){
        $ALL_files_Arr[trim($x_Arr[1])] = $x_Arr[0];
    }else{
        continue;
    }
}

for($i=0; $i < sizeof($TRUE_indexes_Arr); $i++){
    $file_names_Arr[] = $ALL_files_Arr[$TRUE_indexes_Arr[$i]];
}


if($TRUE_indexes_Arr_SIZE !== sizeof($file_names_Arr)){ // Значит, либо не для всех индексов были найдены файлы из списка в файле files.txt, либо какая-то иная ошибка
    die('<p class="error_mes">Почему-то размерности массива индексов ('. $TRUE_indexes_Arr_SIZE. ') и массива найденных файлов, соответствующих логическому выражению для искомых слов ('.  sizeof($file_names_Arr) .') НЕ совпадают. Произошла какая-то ошибка. См. Файл '. $_SERVER['PHP_SELF'] . ', стр.'. __LINE__ . '</p>');
}

echo '9: '. (microtime(true) - $t0). '<br>';

// 10. Сохраняем найденный перечень файлов в файл
file_put_contents($file_finded_FILES_name, implode(PHP_EOL, $file_names_Arr));

// 11. Оформляем полученные имена файлов для вывода на экран

$output = '<p>Затрачено времени: '. round(microtime(true) - $t0, 3). ' сек.</p>';
$output .= '<p class="">Всего найдено '. sizeof($file_names_Arr). ' файлов, соответствующим этим искомым словам. Из них показано <span id="num_showed_links">'. '</span>:';

if(sizeof($file_names_Arr) > $links_NUM_max_output){
    $output .= $INPUT_next_links;
}


$output .= '</p>';


$output .= '<ol id="links">';

// Определяем кодировку файла с перечнем файлов сайта и получаем массив, состоящий из имен этих файлов
$rez_Arr = get_files_Arr($enc_Arr);
//$ALL_files_Arr = $rez_Arr[0];
$ENC_FILE_names_all_files = $rez_Arr[1];

$max_links_output_len = min($links_NUM_max_output, sizeof($file_names_Arr));
for($i=0; $i < $max_links_output_len; $i++){

    // Имя файла перекодированное (только для вывода в виде информации на экран). Актуально, когда в имени файла содержится, например, кириллица
    $file_names_Arr[$i] = ($ENC_FILE_names_all_files === $internal_enc) ? $file_names_Arr[$i] : mb_convert_encoding($file_names_Arr[$i], $internal_enc, $ENC_FILE_names_all_files);

    $href = str_replace('\\', '/', $file_names_Arr[$i]);
    $output .= '<li>'. '<a class="files" href="'. $href. '" title="Открыть в новой вкладке" target="_blank">'. $href. '</a></li>';
}
$output .= '</ol>';
echo $output;

}

// Функция проверяет корректность полученного логического выражения (перед последующей оценкой при помощи eval)
function check_keywords($keywords_Arr, $special_symb_Arr, $message_to_user, $bool_val){
    $bool_expression = implode('', array_map(function ($el) use ($special_symb_Arr, $bool_val){
    if(!in_array($el, $special_symb_Arr, true)){
        return $bool_val;
    }else{
        return $el;
    }
}, $keywords_Arr));

$rez_Arr = eval_keywords($bool_expression, $message_to_user);
return $rez_Arr;
}

// Функция оценивает логическое выражение и выдает результат: true или false
function eval_keywords($bool_expression, $message_to_user){
    $bool_expression_REZ = 0; // true, если есть совпадение с выражением для искомых искомых слов; false - если нет.

    $str_code = "\$bool_expression_REZ = ". $bool_expression;
    @eval($str_code. "|| 1". ";"); // Для проверки корректности выражения $str_code. Если оно верно, результат eval() даст заведомо 1 (true)

    if(!!$bool_expression_REZ){
        eval($str_code. ";"); // Если ошибки не было, получаем фактическое значение

        return array(null, !!$bool_expression_REZ);

    }else{ // Значит, возникла ошибка в выражении для eval()
        return array(-1, $message_to_user);
    }
}




