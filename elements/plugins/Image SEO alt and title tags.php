<?php
/**
 * @name Image SEO alt and title tags
 * @description Gives images without alt or title text the nearest heading, or the page title if there is none
 * @PluginEvents OnWebPagePrerender
 */

use Masterminds\HTML5;
use Masterminds\HTML5\Parser\DOMTreeBuilder;
use Masterminds\HTML5\Parser\Scanner;
use Masterminds\HTML5\Parser\Tokenizer;

// only run on HTML doc types, and on whole pages: a fragment (an AJAX reply, for example) would come back wrapped in <html>
if ($modx->resource && $modx->resource->get('content_type') == 1 && preg_match('/<(html|body)[\s>]/i', (string) $modx->resource->_output)) {
	$core_path = $modx->getOption('imageseo.core_path', null, MODX_CORE_PATH.'components/imageseo/');
	// if another extra is already using this library, stay with its copy: parts of two versions don't work together
	if (!class_exists(HTML5::class, false)) {
		include_once $core_path .'vendor/autoload.php';
	}

	$containerConfig = $modx->getOption('imageseo.containers');
	$containerConfig = $containerConfig ? $containerConfig : 'article, section, header, footer, aside';

	$headerConfig = $modx->getOption('imageseo.headings');
	$headerConfig = $headerConfig ? $headerConfig : 'h1,h2,h3,h4,h5,h6';

	$containers = array_map('trim', explode(',', $containerConfig));
	$headers = array_map('trim', explode(',', $headerConfig));

	// functions declared here by name would clash if the plugin ran twice in a request
	$found = new SplObjectStorage(); // the heading text of each container already looked in
	$getHeadingText = function ($node, $placeholders) use ($headers, $containers, $found) {
		// look in the image's parent, then in each container around it
		for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
			if ($parent !== $node->parentNode && !in_array($parent->tagName, $containers)) {
				continue;
			}
			if (!isset($found[$parent])) {
				$found[$parent] = '';
				foreach ($headers as $header) {
					foreach ($parent->getElementsByTagName($header) as $heading) {
						// use the first with text in it. A logo or a &nbsp; is not text, nor is what is in <noscript>
						$text = strtr($heading->nodeValue, $placeholders);
						if (preg_match('/[^\s\x{A0}]/u', $text)) {
							$found[$parent] = $text;
							break 2;
						}
					}
				}
			}
			if ($found[$parent] !== '') {
				return $found[$parent];
			}
		}
		return '';
	};

	$output = &$modx->resource->_output; // get a reference to the output
	$html5 = new HTML5();
	$page = new class(false, $html5->getOptions()) extends DOMTreeBuilder {
		public $noscript = array();

		public function startTag($name, $attributes = array(), $selfClosing = false) {
			$parent = $this->current;
			$mode = parent::startTag($name, $attributes, $selfClosing);
			// browsers leave <div/> open, but earlier versions closed it and pages may count on that
			if ($selfClosing && $this->current !== $parent && $this->current->nodeName === $name) {
				$this->endTag($name);
				return 0;
			}
			return $name === 'noscript' ? HTML5\Elements::TEXT_RAW : $mode;
		}

		public function text($data) {
			// a stray character before <head>, such as a byte order mark, would open the body too early
			if ($this->insertMode < self::IM_IN_HEAD) {
				return;
			}
			// what is inside <noscript> goes back in unchanged after the page is written
			if ($this->current->nodeName === 'noscript') {
				$key = uniqid('imageseo-noscript-', true) . '-' . count($this->noscript) . '-';
				$this->noscript[$key] = $data;
				$data = $key;
			}
			parent::text($data);
		}
	};

	// drop broken characters, such as half of one left by a cut-off summary, or they would show as question marks
	$substitute = mb_substitute_character();
	mb_substitute_character('none');
	$html = mb_convert_encoding($output, 'UTF-8', 'UTF-8');
	mb_substitute_character($substitute);
	if (method_exists(Scanner::class, 'sequenceMatches')) {
		$tokenizer = new Tokenizer(new Scanner($html), $page);
		$tokenizer->parse();
		$dom = $page->document();
	} else {
		// another extra has already loaded a copy of the library from before 2.4, which reads pages its own way
		$dom = $html5->loadHTML($html);
	}

	$placeholders = array_fill_keys(array_keys($page->noscript), '');
	foreach ($dom->getElementsByTagName('img') as $node) {
		if (!$node->getAttribute('alt')) {
			// we do not have alt text, use the nearest heading or the page's title
			$alt = $getHeadingText($node, $placeholders);
			if ($alt === '') {
				$longtitle = $modx->resource->get('longtitle');
				$alt = $longtitle ? $longtitle : $modx->resource->get('pagetitle');
			}
			$node->setAttribute('alt', $alt);
		}
		if (!$node->getAttribute('title')) {
			//we do not have title text, set it to the same as the alt text
			$node->setAttribute('title', $node->getAttribute('alt'));
		}
	}

	$output = strtr($html5->saveHTML($dom), $page->noscript);
}
