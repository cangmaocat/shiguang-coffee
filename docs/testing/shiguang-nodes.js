/* 输出指定 XD 片段中匹配节点的标签，便于核对 data-name / data-k */
const fs = require('fs');
const path = require('path');
const dir = path.join(__dirname, '..', 'shiguang-coffee', 'resources', 'xd');
function dump(file, re) {
  const html = fs.readFileSync(path.join(dir, file + '.html'), 'utf8');
  const tags = html.match(/<[^>]+>/g) || [];
  for (const t of tags) {
    const name = (/data-name="([^"]*)"/.exec(t) || [])[1] || '';
    const cls = (/class="([^"]*)"/.exec(t) || [])[1] || '';
    if (re.test(name) || re.test(cls)) console.log(t.replace(/\s+/g, ' ').slice(0, 260));
  }
}
const targets = process.argv.slice(2);
const presets = {
  product: ['product', /chip|opt|label|qty|add-cart/],
  cart: ['cart', /addon|coupon|price|total|sum|cart-|note/],
  checkout: ['checkout', /chip|pay|line-|coupon|invoice|note/],
  search: ['search', /promo|guess|hot|hist|clear|cancel/],
  orders: ['orders', /again|pill|order-|filter|tab/],
  member: ['member', /redeem|progress|next-tier|points/],
  profile: ['profile', /svc-|order-|stat-|badge/],
};
for (const k of targets) {
  if (!presets[k]) continue;
  console.log('\n--- ' + k);
  dump(presets[k][0], presets[k][1]);
}
