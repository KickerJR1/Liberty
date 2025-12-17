CREATE TABLE IF NOT EXISTS menu_roles (
    menu_id INT NOT NULL,
    role_id INT NOT NULL,
    PRIMARY KEY (menu_id, role_id),
    CONSTRAINT fk_menu_roles_menu FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE CASCADE,
    CONSTRAINT fk_menu_roles_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
