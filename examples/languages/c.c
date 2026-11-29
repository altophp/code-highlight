#include <stdio.h>
#define GREETING "Hello"

typedef struct {
    const char *name;
    unsigned visits;
} User;

static void greet(const User *user) {
    printf("%s, %s! (%u)\n", GREETING, user->name, user->visits);
}

int main(void) { greet(&(User){ "Ada", 3 }); return 0; }
