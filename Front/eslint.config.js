import antfu from '@antfu/eslint-config'

export default antfu(
  {
    type: 'app',
    vue: true,
    typescript: true,
    lessOpinionated: true,
    markdown: false,
    stylistic: {
      indent: 2,
      quotes: 'single',
      semi: false,
    },
  },
  {
    rules: {
      'no-console': ['error', { allow: ['warn', 'error'] }],
      // 格式交给 Prettier，避免保存时与 ESLint 互相覆盖
      'style/arrow-parens': 'off',
      'style/brace-style': ['error', '1tbs', { allowSingleLine: true }],
      'style/max-statements-per-line': 'off',
      'style/member-delimiter-style': 'off',
      'style/operator-linebreak': 'off',
      'style/quote-props': 'off',
      'vue/singleline-html-element-content-newline': 'off',
    },
  },
)
