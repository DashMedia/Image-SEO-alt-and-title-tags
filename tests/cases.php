<?php
/* The pages to try and what each must give. "was" is what the last published version gave, where that differed. */
$crash = array('status' => 500, 'has' => array(), 'lacks' => array());
$html = function ($body, $head = '') {
    return "<!DOCTYPE html>\n<html lang=\"en\">\n<head><meta charset=\"utf-8\"><title>T</title>{$head}</head>\n<body class=\"home\">\n{$body}\n</body>\n</html>";
};
$section = '<section><h2>Near</h2><p><img src="a.jpg"></p></section>';
$select = '<select><option value="">Pick</option><optgroup label="A"><option value="1">1</option></optgroup><optgroup label="B"><option value="2">2</option></optgroup></select>';
$scripts = '<script>if (1 < 2 && 3 > 2) { x("<p>&amp;</p>"); }</script><script type="application/ld+json">{"name":"A & B","url":"https://example.test/?a=1&b=2"}</script>';
$noscript = '<noscript><img height="1" src="https://example.test/tr?id=1&ev=PageView"/></noscript>';
$conditional = "<!--[if lt IE 9]> <html class=\"old\"> <![endif]-->\n<!--[if gt IE 8]><!--> <html class=\"new\"> <!--<![endif]-->";

return array(
    'prepare' => function ($modx, $site) use ($html, $section, $select, $scripts, $noscript, $conditional) {
        /* Runs just before Image SEO, and changes the site in the way the page is named after */
        $helper = $modx->newObject('modPlugin');
        $helper->fromArray(array('name' => 'Helper', 'plugincode' => '
            if ($modx->getOption("helper.busy")) { return; }
            $modx->setOption("helper.busy", true);
            $resource = $modx->resource;
            switch ($resource->get("pagetitle")) {
                case "Twice": $modx->invokeEvent("OnWebPagePrerender"); break;
                case "Name clash": eval("function getParentNode() {} function getHeadingNode() {} function setAltText() {}"); break;
                case "No resource": $modx->resource = null; $modx->invokeEvent("OnWebPagePrerender"); $modx->resource = $resource; break;
                case "Own settings": $modx->setOption("imageseo.headings", "h3 , h2"); $modx->setOption("imageseo.containers", " div,main , "); break;
                case "Blank settings": $modx->setOption("imageseo.headings", ""); $modx->setOption("imageseo.containers", ""); break;
            }
            $modx->setOption("helper.busy", false);'));
        $event = $modx->newObject('modPluginEvent');
        $event->fromArray(array('event' => 'OnWebPagePrerender', 'priority' => -1, 'propertyset' => 0), '', true, true);
        $events = array($event);
        $helper->addMany($events, 'PluginEvents');
        $helper->save();
        $cut = $modx->newObject('modSnippet');
        $cut->fromArray(array('name' => 'Cut', 'snippet' => 'return substr("caf\xC3\xA9", 0, 4);'));
        $cut->save();

        $pages = array(
            'Containers' => $html('<h1>Site</h1><article><h2>Art</h2><div><img src="1.jpg"></div></article>' . $section
                . '<header><h3>Hea</h3><div><img src="2.jpg"></div></header><footer><h4>Foo</h4><div><img src="3.jpg"></div></footer><aside><h5>Asi</h5><div><img src="4.jpg"></div></aside>'),
            'No heading' => $html('<h1>Site</h1><div><p><img src="a.jpg"></p></div>'),
            'Long title' => $html('<div><img src="a.jpg"></div>'),
            'Own text' => $html('<section><h2>Near</h2><img src="1.jpg" alt="Mine"><img src="2.jpg" title="Tip"><img src="3.jpg" alt="Mine" title="Tip"><img src="4.jpg" alt=""></section>'),
            'Logo heading' => $html('<header><h1><a href="/"><img src="logo.png"></a></h1><h2> </h2><div><img src="1.jpg"></div></header><article><h2></h2><h2>&nbsp;</h2><h2>Second</h2><p><img src="2.jpg"></p></article>'),
            'Lazy logo' => $html('<article><h1><img src="lazy.png"><noscript><img src="logo.png" onload="x()"></noscript> My Site</h1><p><img src="1.jpg"></p></article>'),
            'Dropdown' => $html($select),
            'Fragment' => '<p>Bits &amp; pieces<br/><b>x</B></p>',
            'Fragment with image' => '<div><img src="a.jpg"></div>',
            'No body tag' => '<!DOCTYPE html><html><head><title>T</title></head><p><img src="a.jpg"></p></html>',
            'Image straight in body' => $html('<img src="a.jpg">'),
            'Twice' => $html($section),
            'Name clash' => $html($section),
            'No resource' => $html($section),
            'Own settings' => $html('<main><h2>Two</h2><h3>Three</h3><p><img src="a.jpg"></p></main>'),
            'Blank settings' => $html('<article><h2>Art</h2><p><img src="a.jpg"></p></article>'),
            'Kept as it is' => $html($scripts . '<div class="clear"/><p>after</p>[[Cut]]', $noscript),
            'Conditional comments' => "<!DOCTYPE html>\n{$conditional}\n<head><title>T</title></head>\n<body><p>x</p></body>\n</html>",
            'Byte order mark' => "<!DOCTYPE html>\n<html lang=\"en\">\n\xEF\xBB\xBF<head><title>T</title></head>\n<body class=\"home\"><p>x</p></body>\n</html>",
            'Entities' => $html('<p>&frac12; &nbsp; &lt;b&gt; caf&eacute;</p><pre>' . "\none</pre>"),
            'Not HTML' => '<rss><img src="a.jpg"/><body><br/></body></rss>',
        );
        $ids = array();
        foreach ($pages as $title => $content) {
            $page = $modx->newObject('modDocument');
            $page->fromArray(array('pagetitle' => $title, 'longtitle' => $title === 'Long title' ? 'The long one' : '', 'alias' => strtolower(str_replace(' ', '-', $title)),
                'content' => $content, 'content_type' => $title === 'Not HTML' ? 2 : 1, 'context_key' => 'web', 'published' => 1, 'template' => 0, 'richtext' => 0));
            $page->save();
            $ids[$title] = $page->get('id');
        }
        return $ids;
    },
    'pages' => function ($ids) use ($crash, $scripts, $noscript, $select) {
        $image = function ($file, $alt, $title = null) {
            return '<img src="' . $file . '" alt="' . $alt . '" title="' . ($title === null ? $alt : $title) . '">';
        };
        $near = $image('a.jpg', 'Near');
        return array(
            'the nearest heading, in every container' => array(
                'id' => $ids['Containers'],
                'has' => array($image('1.jpg', 'Art'), $near, $image('2.jpg', 'Hea'), $image('3.jpg', 'Foo'), $image('4.jpg', 'Asi')),
                'was' => array('has' => array($image('1.jpg', 'Art'), $image('a.jpg', 'Containers'), $image('2.jpg', 'Containers'), $image('3.jpg', 'Containers'), $image('4.jpg', 'Containers'))),
            ),
            'no heading around it gives the page title' => array('id' => $ids['No heading'], 'has' => array($image('a.jpg', 'No heading'))),
            'or the long title' => array('id' => $ids['Long title'], 'has' => array($image('a.jpg', 'The long one'))),
            'alt and title already there are kept' => array(
                'id' => $ids['Own text'],
                'has' => array($image('1.jpg', 'Mine'), '<img src="2.jpg" title="Tip" alt="Near">', $image('3.jpg', 'Mine', 'Tip'), $image('4.jpg', 'Near')),
            ),
            'headings without text are passed over' => array(
                'id' => $ids['Logo heading'],
                'has' => array($image('logo.png', 'Logo heading'), $image('1.jpg', 'Logo heading'), $image('2.jpg', 'Second')),
                'was' => array('has' => array($image('logo.png', 'Logo heading'), $image('1.jpg', 'Logo heading'), $image('2.jpg', ''))),
            ),
            'a heading with a noscript in it' => array(
                'id' => $ids['Lazy logo'],
                'has' => array($image('lazy.png', ' My Site') . '<noscript><img src="logo.png" onload="x()"></noscript> My Site</h1>', $image('1.jpg', ' My Site')),
                'was' => array('has' => array($image('1.jpg', '<img src=&quot;logo.png&quot; onload=&quot;x()&quot;> My Site'))),
            ),
            'options stay in their optgroup' => array(
                'id' => $ids['Dropdown'],
                'has' => array($select),
                'was' => array('has' => array('<optgroup label="A"></optgroup><option value="1">1</option>')),
            ),
            'a fragment is left alone' => array(
                'id' => $ids['Fragment'],
                'body' => '<p>Bits &amp; pieces<br/><b>x</B></p>',
                'was' => array('body' => "<!DOCTYPE html>\n<html><p>Bits &amp; pieces<br><b>x</b></p></html>\n"),
            ),
            'a fragment with an image is left alone' => array('id' => $ids['Fragment with image'], 'body' => '<div><img src="a.jpg"></div>', 'was' => array('body' => '') + $crash),
            'a page without a body tag' => array('id' => $ids['No body tag'], 'has' => array($image('a.jpg', 'No body tag')), 'was' => $crash),
            'an image straight in the body, no headings' => array('id' => $ids['Image straight in body'], 'has' => array($image('a.jpg', 'Image straight in body')), 'was' => $crash),
            'running twice in one request' => array('id' => $ids['Twice'], 'has' => array($near), 'was' => $crash),
            'another extra with the same function names' => array('id' => $ids['Name clash'], 'has' => array($near), 'was' => $crash),
            'no resource' => array('id' => $ids['No resource'], 'has' => array($near), 'was' => $crash),
            'its own settings, spaces and all' => array('id' => $ids['Own settings'], 'has' => array($image('a.jpg', 'Three')), 'was' => array('has' => array($image('a.jpg', 'Own settings')))),
            'blank settings give the defaults' => array('id' => $ids['Blank settings'], 'has' => array($image('a.jpg', 'Art'))),
            'scripts, noscript, self-closed tags and cut-off characters' => array(
                'id' => $ids['Kept as it is'],
                'has' => array($scripts, $noscript . '</head>', '<div class="clear"></div><p>after</p>caf' . "\n"),
            ),
            'conditional comments around the html tag' => array('id' => $ids['Conditional comments'], 'has' => array('<!--[if lt IE 9]> <html class="old"> <![endif]--><!--[if gt IE 8]><!--><html class="new"><!--<![endif]-->')),
            'a byte order mark before the head' => array('id' => $ids['Byte order mark'], 'has' => array('<html lang="en"><head><title>T</title></head>' . "\n" . '<body class="home"><p>x</p></body>')),
            'entities' => array('id' => $ids['Entities'], 'has' => array('<p>½ &nbsp; &lt;b&gt; café</p><pre>one</pre>'), 'was' => array('has' => array('<p>&amp;frac12; &nbsp; &lt;b&gt; café</p><pre>' . "\none</pre>"))),
            'other content types are left alone' => array('id' => $ids['Not HTML'], 'body' => '<rss><img src="a.jpg"/><body><br/></body></rss>'),
        );
    },
);
