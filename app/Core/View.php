<?php

namespace App\Core;

/**
 * Blade-like Template Engine
 * Provides Laravel-style templating syntax
 */
class View {
    
    protected $viewPath;
    protected $cachePath;
    protected $data = [];
    protected $sections = [];
    protected $sectionStack = [];
    protected $layout = null;
    
    public function __construct() {
        $this->viewPath = __DIR__ . '/../Views/';
        $this->cachePath = __DIR__ . '/../../cache/views/';
        
        // Create cache directory if it doesn't exist
        if (!file_exists($this->cachePath)) {
            mkdir($this->cachePath, 0755, true);
        }
    }
    
    /**
     * Render a view
     */
    public function render($view, $data = []) {
        $this->data = $data;
        $viewFile = $this->viewPath . $view . '.php';
        
        if (!file_exists($viewFile)) {
            die("View not found: " . $view);
        }
        
        // Compile the child view
        $compiled = $this->compile($viewFile);
        
        // Execute the child view to capture sections and get output
        $output = $this->evaluate($compiled, $data);
        
        error_log("View render - Layout: " . ($this->layout ?? 'NONE'));
        
        // If view extends a layout, compile and render the layout with captured sections
        if ($this->layout) {
            // Convert dot notation to path (layouts.main -> layouts/main)
            $layoutPath = str_replace('.', '/', $this->layout);
            $layoutFile = $this->viewPath . $layoutPath . '.php';
            error_log("View render - Looking for layout: " . $layoutFile);
            if (file_exists($layoutFile)) {
                $layoutCompiled = $this->compile($layoutFile);
                $result = $this->evaluate($layoutCompiled, $data);
                error_log("View render - Layout rendered, length: " . strlen($result));
                return $result;
            } else {
                error_log("View render - Layout file not found!");
            }
        }
        
        // If no layout, return the direct output (for components/includes)
        error_log("View render - No layout, returning output: " . strlen($output));
        return $output;
    }
    
    /**
     * Compile template to PHP
     */
    protected function compile($viewFile) {
        // CACHING DISABLED - Always compile fresh
        // Read view content
        $content = file_get_contents($viewFile);
        
        // Compile template directives
        $compiled = $this->compileDirectives($content);
        
        // Return without caching
        return $compiled;
    }
    
    /**
     * Compile all template directives
     */
    protected function compileDirectives($content) {
        // Compile comments {{-- comment --}}
        $content = $this->compileComments($content);
        
        // Compile @extends
        $content = $this->compileExtends($content);
        
        // Compile @section and @endsection
        $content = $this->compileSections($content);
        
        // Compile @yield
        $content = $this->compileYields($content);
        
        // Compile @include
        $content = $this->compileIncludes($content);
        
        // Compile @if, @elseif, @else, @endif
        $content = $this->compileConditionals($content);
        
        // Compile @foreach, @endforeach
        $content = $this->compileLoops($content);
        
        // Compile @for, @endfor
        $content = $this->compileFor($content);
        
        // Compile @while, @endwhile
        $content = $this->compileWhile($content);
        
        // Compile @auth, @guest
        $content = $this->compileAuth($content);
        
        // Compile @php and @endphp
        $content = $this->compilePhp($content);
        
        // Compile {{ $var }} (escaped)
        $content = $this->compileEchos($content);
        
        // Compile {!! $var !!} (unescaped)
        $content = $this->compileRawEchos($content);
        
        return $content;
    }
    
    /**
     * Compile comments
     */
    protected function compileComments($content) {
        return preg_replace('/{{--(.*?)--}}/s', '', $content);
    }
    
    /**
     * Compile @extends directive
     */
    protected function compileExtends($content) {
        $pattern = '/@extends\([\'"](.+?)[\'"]\)/';
        if (preg_match($pattern, $content, $matches)) {
            $this->layout = $matches[1];
            $content = preg_replace($pattern, '', $content);
        }
        return $content;
    }
    
    /**
     * Compile @section and @endsection
     */
    protected function compileSections($content) {
        // Handle @section with inline content (shorthand): @section('name', 'content')
        $content = preg_replace_callback(
            '/@section\([\'"]([^\'"\)]+)[\'"]\s*,\s*[\'"]([^\'"\)]+)[\'"]\)/',
            function($matches) {
                return '<?php $this->sections["' . $matches[1] . '"] = "' . addslashes($matches[2]) . '"; ?>';
            },
            $content
        );
        
        // Start section (block style)
        $content = preg_replace('/@section\([\'"](.+?)[\'"]\)/', '<?php $this->startSection("$1"); ?>', $content);
        
        // End section
        $content = preg_replace('/@endsection/', '<?php $this->endSection(); ?>', $content);
        
        return $content;
    }
    
    /**
     * Compile @yield directive
     */
    protected function compileYields($content) {
        // Match @yield with optional default value
        return preg_replace_callback(
            '/@yield\([\'"]([^\'"\)]+)[\'"](?:\s*,\s*[\'"]([^\'"\)]*)[\'"])?\)/',
            function($matches) {
                $section = $matches[1];
                $default = isset($matches[2]) ? $matches[2] : '';
                return '<?php echo $this->yieldSection(\'' . $section . '\', \'' . addslashes($default) . '\'); ?>';
            },
            $content
        );
    }
    
    /**
     * Compile @include directive
     */
    protected function compileIncludes($content) {
        $pattern = '/@include\([\'"](.+?)[\'"](,\s*(\[.*?\]))?\)/';
        return preg_replace_callback($pattern, function($matches) {
            $view = addslashes(str_replace('.', '/', $matches[1]));
            $data = isset($matches[3]) ? $matches[3] : '[]';
            return '<?php echo (new \\App\\Core\\View())->render(\'' . $view . '\', array_merge($this->data, ' . $data . ')); ?>';
        }, $content);
    }
    
    /**
     * Compile conditional directives
     */
    protected function compileConditionals($content) {
        // @if - use callback to properly handle nested parentheses
        $content = preg_replace_callback('/@if\s*\(((?:[^()]+|\((?:[^()]+|\([^()]*\))*\))*)\)/', function($matches) {
            return '<?php if(' . $matches[1] . '): ?>';
        }, $content);
        
        // @elseif - use callback to properly handle nested parentheses
        $content = preg_replace_callback('/@elseif\s*\(((?:[^()]+|\((?:[^()]+|\([^()]*\))*\))*)\)/', function($matches) {
            return '<?php elseif(' . $matches[1] . '): ?>';
        }, $content);
        
        // @else
        $content = preg_replace('/@else/', '<?php else: ?>', $content);
        
        // @endif
        $content = preg_replace('/@endif/', '<?php endif; ?>', $content);
        
        // @unless
        $content = preg_replace('/@unless\s*\((.*?)\)/', '<?php if(!($1)): ?>', $content);
        
        // @endunless
        $content = preg_replace('/@endunless/', '<?php endif; ?>', $content);
        
        // @isset
        $content = preg_replace('/@isset\s*\((.*?)\)/', '<?php if(isset($1)): ?>', $content);
        
        // @endisset
        $content = preg_replace('/@endisset/', '<?php endif; ?>', $content);
        
        // @empty
        $content = preg_replace('/@empty\s*\((.*?)\)/', '<?php if(empty($1)): ?>', $content);
        
        // @endempty
        $content = preg_replace('/@endempty/', '<?php endif; ?>', $content);
        
        return $content;
    }
    
    /**
     * Compile loop directives
     */
    protected function compileLoops($content) {
        // @foreach
        $content = preg_replace('/@foreach\s*\((.*?)\)/', '<?php foreach($1): ?>', $content);
        
        // @endforeach
        $content = preg_replace('/@endforeach/', '<?php endforeach; ?>', $content);
        
        // @forelse (foreach with empty handling)
        $content = preg_replace('/@forelse\s*\((.*?)\)/', '<?php $__empty = true; foreach($1): $__empty = false; ?>', $content);
        
        // @empty (for forelse)
        $content = preg_replace('/@empty/', '<?php endforeach; if($__empty): ?>', $content);
        
        // @endforelse
        $content = preg_replace('/@endforelse/', '<?php endif; ?>', $content);
        
        return $content;
    }
    
    /**
     * Compile @for directive
     */
    protected function compileFor($content) {
        $content = preg_replace('/@for\s*\((.*?)\)/', '<?php for($1): ?>', $content);
        $content = preg_replace('/@endfor/', '<?php endfor; ?>', $content);
        return $content;
    }
    
    /**
     * Compile @while directive
     */
    protected function compileWhile($content) {
        $content = preg_replace('/@while\s*\((.*?)\)/', '<?php while($1): ?>', $content);
        $content = preg_replace('/@endwhile/', '<?php endwhile; ?>', $content);
        return $content;
    }
    
    /**
     * Compile authentication directives
     */
    protected function compileAuth($content) {
        // @auth
        $content = preg_replace('/@auth/', '<?php if(isset($_SESSION["user_id"])): ?>', $content);
        
        // @guest
        $content = preg_replace('/@guest/', '<?php if(!isset($_SESSION["user_id"])): ?>', $content);
        
        // @endauth, @endguest
        $content = preg_replace('/@end(auth|guest)/', '<?php endif; ?>', $content);
        
        return $content;
    }
    
    /**
     * Compile @php directive
     */
    protected function compilePhp($content) {
        $content = preg_replace('/@php/', '<?php', $content);
        $content = preg_replace('/@endphp/', '?>', $content);
        return $content;
    }
    
    /**
     * Compile {{ $var }} (escaped output)
     */
    protected function compileEchos($content) {
        return preg_replace('/{{\\s*(.+?)\\s*}}/', '<?php echo htmlspecialchars($1, ENT_QUOTES, "UTF-8"); ?>', $content);
    }
    
    /**
     * Compile {!! $var !!} (raw/unescaped output)
     */
    protected function compileRawEchos($content) {
        return preg_replace('/{!!\\s*(.+?)\\s*!!}/', '<?php echo $1; ?>', $content);
    }
    
    /**
     * Evaluate the compiled template
     */
    protected function evaluate($__compiled, $__data) {
        // Extract data to variables
        extract($__data);
        
        // Start output buffering
        ob_start();
        
        // Evaluate the compiled template
        eval('?>' . $__compiled);
        
        // Return the output
        return ob_get_clean();
    }
    
    /**
     * Start a section
     */
    public function startSection($name) {
        $this->sectionStack[] = $name;
        ob_start();
    }
    
    /**
     * End a section
     */
    public function endSection() {
        if (empty($this->sectionStack)) {
            throw new \Exception('Cannot end section without starting one');
        }
        
        $name = array_pop($this->sectionStack);
        $this->sections[$name] = ob_get_clean();
    }
    
    /**
     * Yield a section
     */
    public function yieldSection($name, $default = '') {
        return isset($this->sections[$name]) ? $this->sections[$name] : $default;
    }
    
    /**
     * Clear cache
     */
    public function clearCache() {
        $files = glob($this->cachePath . '*.php');
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }
}
