/** 省市区级联节点（value 与 label 一致，直接落库省 / 市 / 区文本） */
export interface RegionNode {
  value: string
  label: string
  children?: RegionNode[]
}

/**
 * 省市区演示数据（聚焦川渝 + 少量外省示例）。
 * 正式环境应替换为民政部行政区划接口或引入行政区划数据包。
 */
export const EXPERT_REGION_OPTIONS: RegionNode[] = [
  {
    value: '四川省',
    label: '四川省',
    children: [
      {
        value: '成都市',
        label: '成都市',
        children: [
          { value: '锦江区', label: '锦江区' },
          { value: '武侯区', label: '武侯区' },
          { value: '高新区', label: '高新区' },
        ],
      },
      {
        value: '内江市',
        label: '内江市',
        children: [
          { value: '市中区', label: '市中区' },
          { value: '威远县', label: '威远县' },
          { value: '资中县', label: '资中县' },
          { value: '隆昌市', label: '隆昌市' },
        ],
      },
      {
        value: '自贡市',
        label: '自贡市',
        children: [
          { value: '自流井区', label: '自流井区' },
          { value: '大安区', label: '大安区' },
        ],
      },
      {
        value: '资阳市',
        label: '资阳市',
        children: [{ value: '雁江区', label: '雁江区' }],
      },
    ],
  },
  {
    value: '重庆市',
    label: '重庆市',
    children: [
      { value: '渝中区', label: '渝中区' },
      { value: '江北区', label: '江北区' },
      { value: '南岸区', label: '南岸区' },
    ],
  },
  {
    value: '北京市',
    label: '北京市',
    children: [
      { value: '东城区', label: '东城区' },
      { value: '海淀区', label: '海淀区' },
    ],
  },
  {
    value: '上海市',
    label: '上海市',
    children: [
      { value: '黄浦区', label: '黄浦区' },
      { value: '浦东新区', label: '浦东新区' },
    ],
  },
  {
    value: '广东省',
    label: '广东省',
    children: [
      {
        value: '广州市',
        label: '广州市',
        children: [{ value: '天河区', label: '天河区' }],
      },
      {
        value: '深圳市',
        label: '深圳市',
        children: [{ value: '南山区', label: '南山区' }],
      },
    ],
  },
]

/** 国籍演示选项 */
export const EXPERT_NATIONALITY_OPTIONS = [
  '中国',
  '美国',
  '英国',
  '日本',
  '韩国',
  '新加坡',
  '其他',
]
