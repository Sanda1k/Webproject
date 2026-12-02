SET NAMES utf8mb4;
USE gastro_chef;

INSERT INTO categories (slug, title, description, icon, sort_order) VALUES
  ('kcal', 'Программы 800–2400 ккал', 'Сбалансированные рационы на каждый день для похудения, поддержания формы или набора массы', 'assets/images/icon/kcal.png', 1),
  ('fish', 'Fish', 'Меню с морской и речной рыбой, морепродуктами, свежими овощами и полезными омега-3 кислотами', 'assets/images/icon/fish.png', 2),
  ('veggie', 'Veggie', 'Растительный рацион без мяса и рыбы с полноценным балансом растительного белка и витаминов', 'assets/images/icon/veggie.png', 3),
  ('detox', 'Detox', 'Лёгкое очищение организма на основе натуральных овощных и фруктовых смузи и фрешей', 'assets/images/icon/detox.png', 4),
  ('keto', 'Keto', 'Низкоуглеводное питание с акцентом на полезные жиры и белки для быстрого снижения веса', 'assets/images/icon/keto.png', 5),
  ('table5', '5 стол', 'Щадящее диетическое меню без жареного и острого для комфортного пищеварения', 'assets/images/icon/table.png', 6);

INSERT INTO orders (category_id, client_name, phone, is_test_day) VALUES
  ((SELECT id FROM categories WHERE slug = 'detox'), 'Иван', '+380972140632', 1),
  ((SELECT id FROM categories WHERE slug = 'keto'), 'Анна', '+380689494919', 0);