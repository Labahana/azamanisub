const fs = require('fs');
const path = require('path');
const CleanCSS = require('clean-css');
const { minify } = require('terser');

const srcDir = path.join(__dirname, 'assets', 'src');
const destDir = path.join(__dirname, 'assets');

// Ensure destination directories exist
if (!fs.existsSync(destDir)) fs.mkdirSync(destDir);

async function minifyCSS() {
    const cssSrc = path.join(srcDir, 'css');
    const cssDest = path.join(destDir, 'css');

    if (fs.existsSync(cssSrc)) {
        const files = fs.readdirSync(cssSrc).filter(file => file.endsWith('.css'));
        
        for (const file of files) {
            const srcPath = path.join(cssSrc, file);
            const destPath = path.join(cssDest, file);
            
            const content = fs.readFileSync(srcPath, 'utf8');
            const output = new CleanCSS().minify(content);
            
            if (output.errors.length) {
                console.error(`Error minifying ${file}:`, output.errors);
            } else {
                fs.writeFileSync(destPath, output.styles);
                console.log(`Minified CSS: ${file} (${content.length} -> ${output.styles.length} bytes)`);
            }
        }
    }
}

async function minifyJS() {
    const jsSrc = path.join(srcDir, 'js');
    const jsDest = path.join(destDir, 'js');

    if (fs.existsSync(jsSrc)) {
        const files = fs.readdirSync(jsSrc).filter(file => file.endsWith('.js'));
        
        for (const file of files) {
            const srcPath = path.join(jsSrc, file);
            const destPath = path.join(jsDest, file);
            
            const content = fs.readFileSync(srcPath, 'utf8');
            
            try {
                const result = await minify(content, { sourceMap: false });
                fs.writeFileSync(destPath, result.code);
                console.log(`Minified JS: ${file} (${content.length} -> ${result.code.length} bytes)`);
            } catch (err) {
                console.error(`Error minifying ${file}:`, err);
            }
        }
    }
}

(async () => {
    console.log('Starting Minification...');
    await minifyCSS();
    await minifyJS();
    console.log('Minification Complete.');
})();
