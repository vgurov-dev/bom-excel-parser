// ESLint flat config for Vue 3 + strict TypeScript (npm run lint).
// Requires: eslint, @eslint/js, typescript-eslint, eslint-plugin-vue, globals (see templates/quality/package.scripts.json).
import js from '@eslint/js';
import globals from 'globals';
import pluginVue from 'eslint-plugin-vue';
import tseslint from 'typescript-eslint';

export default tseslint.config(
    { ignores: ['vendor/**', 'public/build/**', 'node_modules/**', 'bootstrap/ssr/**', 'storage/**'] },
    js.configs.recommended,
    ...tseslint.configs.recommended,
    ...pluginVue.configs['flat/recommended'],
    {
        files: ['resources/js/**/*.{ts,vue}'],
        languageOptions: {
            globals: { ...globals.browser },
            parserOptions: { parser: tseslint.parser },
        },
        rules: {
            'vue/multi-word-component-names': 'off',
            '@typescript-eslint/no-unused-vars': ['error', { argsIgnorePattern: '^_', varsIgnorePattern: '^_' }],
            '@typescript-eslint/consistent-type-imports': 'error',
        },
    },
);
